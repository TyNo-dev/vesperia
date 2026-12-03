<?php
namespace App\Core;

/**
 * Accès à la session : valeurs simples, messages "flash" et jeton CSRF.
 */
class Session
{
    public static function get($cle, $defaut = null)
    {
        return isset($_SESSION[$cle]) ? $_SESSION[$cle] : $defaut;
    }

    public static function set($cle, $valeur)
    {
        $_SESSION[$cle] = $valeur;
    }

    public static function retirer($cle)
    {
        unset($_SESSION[$cle]);
    }

    /** Récupère une valeur et la retire de la session. */
    public static function prendre($cle, $defaut = null)
    {
        $valeur = self::get($cle, $defaut);
        self::retirer($cle);
        return $valeur;
    }

    public static function regenerer()
    {
        session_regenerate_id(true);
    }

    public static function detruire()
    {
        $_SESSION = [];
        session_destroy();
    }

    // --- Messages flash : affichés une seule fois, à la page suivante ---

    /**
     * @param string      $type  "succes" ou "erreur"
     * @param string      $texte message affiché à l'utilisateur
     * @param string|null $zone  pour afficher le message à un endroit précis de la page
     *                           (ex : une section du profil) ; null = en haut de la page
     */
    public static function flash($type, $texte, $zone = null)
    {
        $_SESSION['_flash'][] = ['type' => $type, 'texte' => $texte, 'zone' => $zone];
    }

    /** Retourne (et consomme) les messages flash de la zone demandée. */
    public static function flashs($zone = null)
    {
        $tous = self::get('_flash', []);
        $retenus = [];
        $restants = [];
        foreach ($tous as $message) {
            if ($message['zone'] === $zone) {
                $retenus[] = $message;
            } else {
                $restants[] = $message;
            }
        }
        $_SESSION['_flash'] = $restants;
        return $retenus;
    }

    // --- Protection CSRF : chaque formulaire POST envoie ce jeton ---

    public static function jetonCsrf()
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(openssl_random_pseudo_bytes(16));
        }
        return $_SESSION['_csrf'];
    }

    public static function jetonValide($jeton)
    {
        return is_string($jeton) && !empty($_SESSION['_csrf']) && $jeton === $_SESSION['_csrf'];
    }
}
