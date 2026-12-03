<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Repositories\CreneauRepository;
use App\Repositories\ModuleRepository;
use App\Repositories\UtilisateurRepository;
use App\Services\Apparence;
use App\Services\AvatarService;
use App\Support\Semaine;

/**
 * Page profil : photo, informations, personnalisation, mot de passe, suppression du compte.
 *
 * Chaque formulaire a sa propre route. Après traitement, on revient sur la page
 * à la bonne section, avec un message affiché dans cette section (zone flash).
 */
class ProfilController extends Controller
{
    public function index()
    {
        $moi = $this->utilisateur();

        return $this->vue('profil/index', [
            'titre'        => 'Mon profil',
            'stats'        => (new CreneauRepository($this->db()))->statistiques($moi['id']),
            'nbModules'    => (new ModuleRepository($this->db()))->compter($moi['id']),
            'membreDepuis' => Semaine::moisAnnee($moi['created_at']),
            'accents'      => Apparence::couleursAccent(),
            'themes'       => Apparence::themes(),
            'degrades'     => Apparence::degradesAvatar(),
        ]);
    }

    // --- Photo ---

    public function envoyerPhoto()
    {
        $moi = $this->utilisateur();
        $avatars = new AvatarService();

        try {
            $chemin = $avatars->enregistrer($this->requete->fichier('photo'), $moi['id']);
        } catch (\InvalidArgumentException $e) {
            return $this->retour('erreur', $e->getMessage(), 'photo');
        }

        $avatars->supprimer($moi['avatar']);
        $this->utilisateurs()->modifierAvatar($moi['id'], $chemin);
        return $this->retour('succes', "Photo de profil mise à jour.", 'photo');
    }

    public function supprimerPhoto()
    {
        $moi = $this->utilisateur();
        (new AvatarService())->supprimer($moi['avatar']);
        $this->utilisateurs()->modifierAvatar($moi['id'], null);
        return $this->retour('succes', "Photo supprimée : tes initiales sont affichées à la place.", 'photo');
    }

    public function couleurAvatar()
    {
        $couleur = $this->requete->input('couleur_avatar');
        if (!array_key_exists($couleur, Apparence::degradesAvatar())) {
            return $this->retour('erreur', "Couleur inconnue.", 'photo');
        }
        $this->utilisateurs()->modifierCouleurAvatar($this->utilisateur()['id'], $couleur);
        return $this->retour('succes', "Couleur de l'avatar mise à jour.", 'photo');
    }

    // --- Informations ---

    public function infos()
    {
        $moi = $this->utilisateur();
        $prenom = $this->requete->input('prenom', '');
        $nom = $this->requete->input('nom', '');
        $email = $this->requete->input('email', '');
        $formation = $this->requete->input('formation', '');

        if ($nom === '' || $email === '') {
            return $this->retour('erreur', "Le nom et l'email sont obligatoires.", 'infos');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->retour('erreur', "Cette adresse email n'est pas valide.", 'infos');
        }
        if (mb_strlen($prenom) > 100 || mb_strlen($nom) > 100 || mb_strlen($formation) > 150) {
            return $this->retour('erreur', "Un des champs est trop long.", 'infos');
        }
        if ($this->utilisateurs()->emailUtilise($email, $moi['id'])) {
            return $this->retour('erreur', "Un autre compte utilise déjà cet email.", 'infos');
        }

        $this->utilisateurs()->modifierInfos($moi['id'], $prenom ?: null, $nom, $email, $formation ?: null);
        return $this->retour('succes', "Informations enregistrées.", 'infos');
    }

    // --- Personnalisation ---

    public function personnalisation()
    {
        $accent = $this->requete->input('couleur_accent');
        $theme = $this->requete->input('theme');
        $debut = (int) $this->requete->input('heure_debut_grille');
        $fin = (int) $this->requete->input('heure_fin_grille');

        if (!array_key_exists($accent, Apparence::couleursAccent())) {
            return $this->retour('erreur', "Couleur inconnue.", 'personnalisation');
        }
        if (!array_key_exists($theme, Apparence::themes())) {
            return $this->retour('erreur', "Thème inconnu.", 'personnalisation');
        }
        if ($debut < 0 || $fin > 24 || $fin <= $debut) {
            return $this->retour('erreur', "L'heure de fin de la grille doit être après l'heure de début.", 'personnalisation');
        }

        $this->utilisateurs()->modifierPreferences(
            $this->utilisateur()['id'], $accent, $theme, $this->requete->a('afficher_weekend'), $debut, $fin
        );
        return $this->retour('succes', "Préférences enregistrées.", 'personnalisation');
    }

    /**
     * Bouton soleil/lune de la barre du haut (appel JavaScript).
     * Reçoit : theme ("clair", "sombre" ou "auto"). Répond en JSON.
     */
    public function theme()
    {
        $theme = $this->requete->input('theme');
        if (!array_key_exists($theme, Apparence::themes())) {
            return $this->json(['succes' => false, 'erreur' => 'Thème inconnu'], 422);
        }
        $this->utilisateurs()->modifierTheme($this->utilisateur()['id'], $theme);
        return $this->json(['succes' => true]);
    }

    // --- Sécurité ---

    public function motDePasse()
    {
        $moi = $this->utilisateur();
        $nouveau = $this->requete->brut('nouveau', '');

        if (!password_verify($this->requete->brut('actuel', ''), $moi['mot_de_passe'])) {
            return $this->retour('erreur', "Le mot de passe actuel est incorrect.", 'securite');
        }
        if (strlen($nouveau) < 6) {
            return $this->retour('erreur', "Le nouveau mot de passe doit faire au moins 6 caractères.", 'securite');
        }
        if ($nouveau !== $this->requete->brut('confirmation', '')) {
            return $this->retour('erreur', "Les deux nouveaux mots de passe ne correspondent pas.", 'securite');
        }

        $this->utilisateurs()->modifierMotDePasse($moi['id'], password_hash($nouveau, PASSWORD_DEFAULT));
        return $this->retour('succes', "Mot de passe modifié.", 'securite');
    }

    public function supprimerCompte()
    {
        $moi = $this->utilisateur();
        if (!$this->requete->a('confirmer') || !password_verify($this->requete->brut('mot_de_passe', ''), $moi['mot_de_passe'])) {
            return $this->retour('erreur', "Mot de passe incorrect ou case non cochée : rien n'a été supprimé.", 'danger');
        }

        (new AvatarService())->supprimer($moi['avatar']);
        $this->utilisateurs()->supprimer($moi['id']);
        Auth::deconnecter();
        return $this->rediriger('connexion');
    }

    // --- Outils internes ---

    /** Message dans la section concernée, puis retour sur la page profil à cette section. */
    private function retour($type, $message, $section)
    {
        Session::flash($type, $message, $section);
        return $this->rediriger('profil', [], $section);
    }

    private function utilisateurs()
    {
        return new UtilisateurRepository($this->db());
    }
}
