<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Repositories\UtilisateurRepository;

/**
 * Connexion, inscription et déconnexion.
 */
class AuthController extends Controller
{
    public function formulaireConnexion()
    {
        if (Auth::estConnecte()) {
            return $this->rediriger('planning');
        }
        return $this->vue('auth/connexion', ['titre' => 'Connexion'], 'layouts/auth');
    }

    public function connexion()
    {
        $email = $this->requete->input('email', '');
        $utilisateur = $this->utilisateurs()->trouverParEmail($email);

        if (!$utilisateur || !password_verify($this->requete->brut('mot_de_passe', ''), $utilisateur['mot_de_passe'])) {
            return $this->vue('auth/connexion', [
                'titre'  => 'Connexion',
                'erreur' => "Email ou mot de passe incorrect.",
                'email'  => $email,
            ], 'layouts/auth');
        }

        Auth::connecter($utilisateur);
        return $this->rediriger('planning');
    }

    public function formulaireInscription()
    {
        if (Auth::estConnecte()) {
            return $this->rediriger('planning');
        }
        return $this->vue('auth/inscription', ['titre' => 'Créer un compte'], 'layouts/auth');
    }

    public function inscription()
    {
        $nom = $this->requete->input('nom', '');
        $email = $this->requete->input('email', '');
        $motDePasse = $this->requete->brut('mot_de_passe', '');
        $depot = $this->utilisateurs();

        if ($nom === '' || $email === '' || $motDePasse === '') {
            $erreur = "Merci de remplir tous les champs.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreur = "Cette adresse email n'est pas valide.";
        } elseif (strlen($motDePasse) < 6) {
            $erreur = "Le mot de passe doit faire au moins 6 caractères.";
        } elseif ($depot->emailUtilise($email)) {
            $erreur = "Un compte existe déjà avec cet email.";
        } else {
            $erreur = null;
        }

        if ($erreur) {
            return $this->vue('auth/inscription', [
                'titre' => 'Créer un compte', 'erreur' => $erreur, 'nom' => $nom, 'email' => $email,
            ], 'layouts/auth');
        }

        $estPremierCompte = $depot->compter() === 0;
        $id = $depot->creer($nom, $email, password_hash($motDePasse, PASSWORD_DEFAULT));

        // Données créées avant l'ajout des comptes : on les donne au premier inscrit
        if ($estPremierCompte) {
            $depot->rattacherDonneesSansProprietaire($id);
        }

        Auth::connecter($depot->trouver($id));
        return $this->rediriger('planning');
    }

    public function deconnexion()
    {
        Auth::deconnecter();
        return $this->rediriger('connexion');
    }

    private function utilisateurs()
    {
        return new UtilisateurRepository($this->db());
    }
}
