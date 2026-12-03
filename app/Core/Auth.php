<?php
namespace App\Core;

use App\Repositories\UtilisateurRepository;

/**
 * Utilisateur connecté.
 */
class Auth
{
    private static $utilisateur = null;

    public static function connecter(array $utilisateur)
    {
        Session::regenerer(); // nouvel identifiant de session à chaque connexion
        Session::set('utilisateur_id', (int) $utilisateur['id']);
        self::$utilisateur = null;
    }

    public static function deconnecter()
    {
        self::$utilisateur = null;
        Session::detruire();
    }

    public static function estConnecte()
    {
        return self::id() !== null;
    }

    public static function id()
    {
        $id = Session::get('utilisateur_id');
        return $id === null ? null : (int) $id;
    }

    /**
     * Profil complet de l'utilisateur connecté (chargé une fois par requête).
     *
     * @return array|null
     */
    public static function utilisateur()
    {
        if (self::$utilisateur === null && self::estConnecte()) {
            $depot = new UtilisateurRepository(Database::connexion());
            self::$utilisateur = $depot->trouver(self::id());
        }
        return self::$utilisateur;
    }

    /** À appeler après une modification du profil pour relire les données. */
    public static function rafraichir()
    {
        self::$utilisateur = null;
    }
}
