<?php
namespace App\Core;

/**
 * La requête HTTP en cours (paramètres GET/POST, fichiers, méthode, route).
 */
class Request
{
    private $get;
    private $post;
    private $fichiers;
    private $serveur;

    public function __construct(array $get, array $post, array $fichiers, array $serveur)
    {
        $this->get = $get;
        $this->post = $post;
        $this->fichiers = $fichiers;
        $this->serveur = $serveur;
    }

    public static function depuisGlobales()
    {
        return new self($_GET, $_POST, $_FILES, $_SERVER);
    }

    public function methode()
    {
        return isset($this->serveur['REQUEST_METHOD']) ? strtoupper($this->serveur['REQUEST_METHOD']) : 'GET';
    }

    public function estPost()
    {
        return $this->methode() === 'POST';
    }

    /**
     * Nom de la route demandée, ex : "creneaux/modifier" (paramètre ?r=).
     */
    public function route()
    {
        $route = isset($this->get['r']) ? trim($this->get['r'], '/') : '';
        return $route === '' ? 'planning' : $route;
    }

    /** Paramètre d'URL (?cle=valeur). */
    public function query($cle, $defaut = null)
    {
        return isset($this->get[$cle]) ? $this->get[$cle] : $defaut;
    }

    /** Champ de formulaire envoyé en POST. Les chaînes sont nettoyées des espaces autour. */
    public function input($cle, $defaut = null)
    {
        if (!isset($this->post[$cle])) {
            return $defaut;
        }
        return is_string($this->post[$cle]) ? trim($this->post[$cle]) : $this->post[$cle];
    }

    /** Champ de formulaire brut (sans trim), pour les mots de passe. */
    public function brut($cle, $defaut = null)
    {
        return isset($this->post[$cle]) ? $this->post[$cle] : $defaut;
    }

    public function a($cle)
    {
        return isset($this->post[$cle]);
    }

    public function tousLesChamps()
    {
        return $this->post;
    }

    public function fichier($cle)
    {
        return isset($this->fichiers[$cle]) ? $this->fichiers[$cle] : null;
    }

    /**
     * Vrai si le corps de la requête dépassait post_max_size : PHP vide alors $_POST et $_FILES.
     */
    public function corpsTropGros()
    {
        return $this->estPost() && empty($this->post) && !empty($this->serveur['CONTENT_LENGTH']);
    }

    public function attendJson()
    {
        $accept = isset($this->serveur['HTTP_ACCEPT']) ? $this->serveur['HTTP_ACCEPT'] : '';
        return strpos($accept, 'application/json') !== false;
    }
}
