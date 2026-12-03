<?php
namespace App\Core;

/**
 * Réponse renvoyée par un contrôleur. Rien n'est envoyé au navigateur
 * avant l'appel à envoyer(), ce qui rend les contrôleurs faciles à tester.
 */
class Response
{
    private $statut;
    private $entetes;
    private $corps;

    public function __construct($corps = '', $statut = 200, array $entetes = [])
    {
        $this->corps = $corps;
        $this->statut = $statut;
        $this->entetes = $entetes + ['Content-Type' => 'text/html; charset=UTF-8'];
    }

    public static function html($corps, $statut = 200)
    {
        return new self($corps, $statut);
    }

    public static function json($donnees, $statut = 200)
    {
        return new self(json_encode($donnees), $statut, ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    public static function redirection($url)
    {
        return new self('', 302, ['Location' => $url]);
    }

    public function statut()
    {
        return $this->statut;
    }

    public function entete($nom)
    {
        return isset($this->entetes[$nom]) ? $this->entetes[$nom] : null;
    }

    public function corps()
    {
        return $this->corps;
    }

    public function envoyer()
    {
        http_response_code($this->statut);
        foreach ($this->entetes as $nom => $valeur) {
            header($nom . ': ' . $valeur);
        }
        echo $this->corps;
    }
}
