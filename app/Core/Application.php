<?php
namespace App\Core;

/**
 * Traite une requête du début à la fin : routage, puis transformation
 * de toute erreur en page d'erreur propre (ou en JSON pour les appels JavaScript).
 */
class Application
{
    private $routeur;

    public function __construct()
    {
        $this->routeur = new Router();
        $routes = $this->routeur; // variable utilisée dans routes.php
        require RACINE . '/app/routes.php';
    }

    /**
     * @return Response
     */
    public function traiter(Request $requete)
    {
        try {
            return $this->routeur->traiter($requete);
        } catch (HttpException $e) {
            return $this->erreur($requete, $e->statut(), $e->getMessage());
        } catch (\Exception $e) {
            error_log((string) $e);
            $message = Config::get('app.debug')
                ? get_class($e) . ' : ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')'
                : "Une erreur inattendue est survenue. Réessaie dans un instant.";
            return $this->erreur($requete, 500, $message);
        }
    }

    private function erreur(Request $requete, $statut, $message)
    {
        if ($requete->attendJson()) {
            return Response::json(['succes' => false, 'erreur' => $message], $statut);
        }

        $titres = [404 => 'Page introuvable', 405 => 'Action impossible', 500 => 'Erreur'];
        $titre = isset($titres[$statut]) ? $titres[$statut] : 'Erreur';

        return Response::html(View::rendre('erreurs/erreur', [
            'titre'   => $titre,
            'statut'  => $statut,
            'message' => $message,
        ], 'layouts/auth'), $statut);
    }
}
