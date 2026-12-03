<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\CreneauRepository;
use App\Repositories\ModuleRepository;
use App\Support\Heure;
use App\Validation\CreneauValidator;

/**
 * Ajout, modification et suppression d'un créneau.
 * Le même formulaire (templates/creneaux/formulaire.php) sert à l'ajout et à la modification.
 */
class CreneauController extends Controller
{
    public function formulaireAjout()
    {
        return $this->afficherFormulaire(null, [
            'jour' => $this->requete->query('jour', ''), 'type' => 'cours',
        ]);
    }

    public function ajouter()
    {
        $resultat = $this->valider();
        if ($resultat['erreurs']) {
            return $this->afficherFormulaire(null, $this->requete->tousLesChamps(), $resultat['erreurs']);
        }

        $this->creneaux()->creer($this->idUtilisateur(), $resultat['donnees']);
        Session::flash('succes', "Créneau ajouté.");
        return $this->rediriger('planning');
    }

    public function formulaireModification()
    {
        $creneau = $this->trouverOuEchouer($this->requete->query('id'));
        $creneau['heure_debut'] = Heure::courte($creneau['heure_debut']);
        $creneau['heure_fin'] = Heure::courte($creneau['heure_fin']);
        return $this->afficherFormulaire($creneau, $creneau);
    }

    public function modifier()
    {
        $creneau = $this->trouverOuEchouer($this->requete->input('id'));

        $resultat = $this->valider();
        if ($resultat['erreurs']) {
            return $this->afficherFormulaire($creneau, $this->requete->tousLesChamps(), $resultat['erreurs']);
        }

        $this->creneaux()->modifier($creneau['id'], $this->idUtilisateur(), $resultat['donnees']);
        Session::flash('succes', "Créneau modifié.");
        return $this->rediriger('planning');
    }

    public function supprimer()
    {
        $creneau = $this->trouverOuEchouer($this->requete->input('id'));
        $this->creneaux()->supprimer($creneau['id'], $this->idUtilisateur());
        Session::flash('succes', "Créneau supprimé.");
        return $this->rediriger('planning');
    }

    // --- Outils internes ---

    /**
     * @param array|null $creneau créneau modifié, ou null pour un ajout
     * @param array      $valeurs valeurs affichées dans les champs
     */
    private function afficherFormulaire($creneau, array $valeurs, array $erreurs = [])
    {
        return $this->vue('creneaux/formulaire', [
            'titre'   => $creneau ? 'Modifier le créneau' : 'Ajouter un créneau',
            'creneau' => $creneau,
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'modules' => (new ModuleRepository($this->db()))->tousPourUtilisateur($this->idUtilisateur()),
        ]);
    }

    private function valider()
    {
        $modules = (new ModuleRepository($this->db()))->tousPourUtilisateur($this->idUtilisateur());
        $ids = array_map(function ($m) { return $m['id']; }, $modules);
        return (new CreneauValidator())->valider($this->requete->tousLesChamps(), $ids);
    }

    private function trouverOuEchouer($id)
    {
        $creneau = $this->creneaux()->trouver((int) $id, $this->idUtilisateur());
        if (!$creneau) {
            throw $this->introuvable("Ce créneau n'existe pas.");
        }
        return $creneau;
    }

    private function creneaux()
    {
        return new CreneauRepository($this->db());
    }

    private function idUtilisateur()
    {
        return $this->utilisateur()['id'];
    }
}
