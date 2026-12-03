<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Repositories\ModuleRepository;
use App\Validation\ModuleValidator;

/**
 * Modules : séances réutilisables (ex : un entraînement) que l'on peut
 * placer plusieurs fois dans l'emploi du temps.
 */
class ModuleController extends Controller
{
    public function liste()
    {
        return $this->vue('modules/liste', [
            'titre'   => 'Mes modules',
            'modules' => $this->modules()->tousPourUtilisateur($this->idUtilisateur()),
        ]);
    }

    public function formulaireAjout()
    {
        return $this->afficherFormulaire(null, []);
    }

    public function ajouter()
    {
        $resultat = (new ModuleValidator())->valider($this->requete->tousLesChamps());
        if ($resultat['erreurs']) {
            return $this->afficherFormulaire(null, $this->requete->tousLesChamps(), $resultat['erreurs']);
        }

        $this->modules()->creer($this->idUtilisateur(), $resultat['donnees']);
        Session::flash('succes', "Module créé.");
        return $this->rediriger('modules');
    }

    public function formulaireModification()
    {
        $module = $this->trouverOuEchouer($this->requete->query('id'));
        return $this->afficherFormulaire($module, $module);
    }

    public function modifier()
    {
        $module = $this->trouverOuEchouer($this->requete->input('id'));

        $resultat = (new ModuleValidator())->valider($this->requete->tousLesChamps());
        if ($resultat['erreurs']) {
            return $this->afficherFormulaire($module, $this->requete->tousLesChamps(), $resultat['erreurs']);
        }

        $this->modules()->modifier($module['id'], $this->idUtilisateur(), $resultat['donnees']);
        Session::flash('succes', "Module enregistré.");
        return $this->rediriger('modules');
    }

    public function dupliquer()
    {
        $module = $this->trouverOuEchouer($this->requete->input('id'));
        $this->modules()->dupliquer($module['id'], $this->idUtilisateur());
        Session::flash('succes', "Module dupliqué.");
        return $this->rediriger('modules');
    }

    public function supprimer()
    {
        $module = $this->trouverOuEchouer($this->requete->input('id'));
        $this->modules()->supprimer($module['id'], $this->idUtilisateur());
        Session::flash('succes', "Module supprimé. Ses créneaux sont devenus des créneaux libres.");
        return $this->rediriger('modules');
    }

    // --- Outils internes ---

    private function afficherFormulaire($module, array $valeurs, array $erreurs = [])
    {
        return $this->vue('modules/formulaire', [
            'titre'   => $module ? 'Modifier le module' : 'Créer un module',
            'module'  => $module,
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
        ]);
    }

    private function trouverOuEchouer($id)
    {
        $module = $this->modules()->trouver((int) $id, $this->idUtilisateur());
        if (!$module) {
            throw $this->introuvable("Ce module n'existe pas.");
        }
        return $module;
    }

    private function modules()
    {
        return new ModuleRepository($this->db());
    }

    private function idUtilisateur()
    {
        return $this->utilisateur()['id'];
    }
}
