<?php
namespace App\Core;

use PDO;

/**
 * Connexion unique à la base de données, ouverte au premier usage.
 */
class Database
{
    private static $pdo = null;

    /**
     * @return PDO
     */
    public static function connexion()
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=utf8mb4',
                Config::get('bdd.hote'),
                Config::get('bdd.base')
            );
            self::$pdo = new PDO($dsn, Config::get('bdd.utilisateur'), Config::get('bdd.mot_de_passe'), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }

    /**
     * Permet de fournir une connexion déjà ouverte (utile pour les scripts et les tests).
     */
    public static function utiliser(PDO $pdo)
    {
        self::$pdo = $pdo;
    }
}
