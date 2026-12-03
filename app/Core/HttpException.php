<?php
namespace App\Core;

/**
 * Erreur HTTP à afficher proprement (404, 403…).
 *
 *     throw new HttpException(404, "Ce créneau n'existe pas.");
 */
class HttpException extends \Exception
{
    private $statut;

    public function __construct($statut, $message = '')
    {
        parent::__construct($message);
        $this->statut = $statut;
    }

    public function statut()
    {
        return $this->statut;
    }
}
