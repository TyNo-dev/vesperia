<?php
namespace App\Core;

/**
 * Accès en lecture à la configuration (config/config.php).
 *
 *     Config::get('bdd.hote');
 *     Config::get('app.debug', false);
 */
class Config
{
    private static $valeurs = [];

    public static function charger(array $valeurs)
    {
        self::$valeurs = $valeurs;
    }

    public static function get($cle, $defaut = null)
    {
        $valeur = self::$valeurs;
        foreach (explode('.', $cle) as $morceau) {
            if (!is_array($valeur) || !array_key_exists($morceau, $valeur)) {
                return $defaut;
            }
            $valeur = $valeur[$morceau];
        }
        return $valeur;
    }
}
