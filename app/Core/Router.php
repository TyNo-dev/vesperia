<?php
namespace App\Core;

/**
 * Associe chaque route (méthode + nom) à une méthode de contrôleur,
 * et applique les vérifications communes : connexion obligatoire et jeton CSRF.
 *
 * Les routes sont déclarées dans app/routes.php.
 */
class Router
{
    private $routes = [];

    public function get($chemin, $action, array $options = [])
    {
        $this->ajouter('GET', $chemin, $action, $options);
    }

    public function post($chemin, $action, array $options = [])
    {
        $this->ajouter('POST', $chemin, $action, $options);
    }

    /**
     * @param string $action  "NomController@methode" (classe du dossier app/Controllers)
     * @param array  $options "public" => true pour une page accessible sans être connecté
     */
    public function ajouter($methode, $chemin, $action, array $options = [])
    {
        $this->routes[$methode . ' ' . trim($chemin, '/')] = [
            'action' => $action,
            'public' => !empty($options['public']),
        ];
    }

    /**
     * @return Response
     */
    public function traiter(Request $requete)
    {
        $cle = $requete->methode() . ' ' . $requete->route();

        if (!isset($this->routes[$cle])) {
            $autreMethode = ($requete->estPost() ? 'GET ' : 'POST ') . $requete->route();
            if (isset($this->routes[$autreMethode])) {
                throw new HttpException(405, "Cette page n'accepte pas ce type de requête.");
            }
            throw new HttpException(404, "Cette page n'existe pas.");
        }

        $route = $this->routes[$cle];

        if (!$route['public'] && !Auth::estConnecte()) {
            return $requete->attendJson()
                ? Response::json(['succes' => false, 'erreur' => 'Non connecté'], 401)
                : Response::redirection(url('connexion'));
        }

        if ($requete->estPost()) {
            $refus = $this->verifierPost($requete);
            if ($refus !== null) {
                return $refus;
            }
        }

        list($classe, $methode) = explode('@', $route['action']);
        $classe = 'App\\Controllers\\' . $classe;
        $controleur = new $classe($requete);

        return $controleur->$methode();
    }

    /**
     * Refuse les formulaires sans jeton CSRF valide ou trop volumineux.
     *
     * @return Response|null null si la requête peut continuer
     */
    private function verifierPost(Request $requete)
    {
        if ($requete->corpsTropGros()) {
            $message = "L'envoi est trop volumineux.";
        } elseif (!Session::jetonValide($requete->brut('_jeton'))) {
            $message = "La page a expiré, réessaie.";
        } else {
            return null;
        }

        if ($requete->attendJson()) {
            return Response::json(['succes' => false, 'erreur' => $message], 400);
        }
        Session::flash('erreur', $message);
        // Retour sur la page du formulaire : "profil/photo" -> "profil", sinon l'accueil
        $retour = $requete->route();
        while ($retour !== '' && !isset($this->routes['GET ' . $retour])) {
            $retour = (string) substr($retour, 0, (int) strrpos($retour, '/'));
        }
        return Response::redirection(url($retour !== '' ? $retour : 'planning'));
    }
}
