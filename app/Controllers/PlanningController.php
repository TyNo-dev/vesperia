<?php
namespace App\Controllers;

use App\Core\Config;
use App\Core\Controller;
use App\Repositories\CreneauRepository;
use App\Services\Planning;
use App\Support\Heure;
use App\Support\Semaine;

/**
 * Page d'accueil : emploi du temps de la semaine et créneaux du jour.
 */
class PlanningController extends Controller
{
    public function index()
    {
        $moi = $this->utilisateur();
        $creneaux = (new CreneauRepository($this->db()))->tousPourUtilisateur($moi['id']);

        $planning = new Planning(
            $creneaux,
            $moi,
            Heure::maintenant(),
            Semaine::aujourdhui(),
            Config::get('planning.px_par_heure')
        );

        return $this->vue('planning/index', [
            'titre'    => 'Emploi du temps',
            'planning' => $planning,
        ]);
    }

    /**
     * Appelé en JavaScript après un glisser-déposer dans la grille.
     * Reçoit : id, jour, heure_debut, heure_fin. Répond en JSON.
     */
    public function deplacer()
    {
        $id = (int) $this->requete->input('id');
        $jour = $this->requete->input('jour');
        $debut = $this->requete->input('heure_debut');
        $fin = $this->requete->input('heure_fin');

        if (!Semaine::estJour($jour) || !Heure::estValide($debut) || !Heure::estValide($fin) || $fin <= $debut) {
            return $this->json(['succes' => false, 'erreur' => 'Jour ou horaires invalides'], 422);
        }

        $depot = new CreneauRepository($this->db());
        if (!$depot->trouver($id, $this->utilisateur()['id'])) {
            return $this->json(['succes' => false, 'erreur' => 'Créneau introuvable'], 404);
        }

        $depot->deplacer($id, $this->utilisateur()['id'], $jour, $debut, $fin);
        return $this->json(['succes' => true]);
    }
}
