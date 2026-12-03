<?php
namespace App\Core;

use App\Repositories\CreneauRepository;

/**
 * Classe de base des contrôleurs : accès à la requête et raccourcis
 * pour afficher une page, rediriger ou répondre en JSON.
 */
abstract class Controller
{
    /** @var Request */
    protected $requete;

    public function __construct(Request $requete)
    {
        $this->requete = $requete;
    }

    /**
     * Affiche un gabarit dans la mise en page principale.
     *
     * @param string $gabarit ex : "modules/liste"
     */
    protected function vue($gabarit, array $donnees = [], $miseEnPage = 'layouts/app')
    {
        if ($miseEnPage === 'layouts/app') {
            $donnees = array_merge($this->donneesMiseEnPage(), $donnees);
        }
        return Response::html(View::rendre($gabarit, $donnees, $miseEnPage));
    }

    /**
     * Redirige vers une route de l'application.
     *
     *     return $this->rediriger('creneaux/modifier', ['id' => 3]);
     */
    protected function rediriger($route, array $parametres = [], $ancre = '')
    {
        return Response::redirection(url($route, $parametres) . ($ancre !== '' ? '#' . $ancre : ''));
    }

    protected function json($donnees, $statut = 200)
    {
        return Response::json($donnees, $statut);
    }

    /** Profil de l'utilisateur connecté. */
    protected function utilisateur()
    {
        return Auth::utilisateur();
    }

    protected function db()
    {
        return Database::connexion();
    }

    protected function introuvable($message = "Cet élément n'existe pas.")
    {
        return new HttpException(404, $message);
    }

    /**
     * Données dont la mise en page a besoin sur toutes les pages
     * (barre latérale, barre du haut).
     */
    private function donneesMiseEnPage()
    {
        $utilisateur = $this->utilisateur();
        $resume = ['nb' => 0, 'minutes' => 0];
        if ($utilisateur) {
            $depot = new CreneauRepository($this->db());
            $resume = $depot->statistiques($utilisateur['id']);
        }

        return [
            'moi'         => $utilisateur,
            'resume'      => $resume,
            'routeActive' => $this->requete->route(),
            'titre'       => '',
        ];
    }
}
