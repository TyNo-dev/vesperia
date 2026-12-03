<?php
/**
 * Démarrage de l'application : chargement automatique des classes,
 * configuration, session et gestion des erreurs.
 *
 * Inclus une seule fois, par index.php.
 */

define('RACINE', dirname(__DIR__));

// Chargement automatique : App\Core\Router -> app/Core/Router.php
spl_autoload_register(function ($classe) {
    $prefixe = 'App\\';
    if (strpos($classe, $prefixe) !== 0) {
        return;
    }
    $fichier = RACINE . '/app/' . str_replace('\\', '/', substr($classe, strlen($prefixe))) . '.php';
    if (is_file($fichier)) {
        require $fichier;
    }
});

require RACINE . '/app/helpers.php';

App\Core\Config::charger(require RACINE . '/config/config.php');

date_default_timezone_set(App\Core\Config::get('app.fuseau'));
mb_internal_encoding('UTF-8');

error_reporting(E_ALL);
ini_set('display_errors', App\Core\Config::get('app.debug') ? '1' : '0');

// Toute erreur PHP devient une exception, gérée au même endroit (index.php)
set_error_handler(function ($niveau, $message, $fichier, $ligne) {
    if (!(error_reporting() & $niveau)) {
        return false;
    }
    throw new ErrorException($message, 0, $niveau, $fichier, $ligne);
});

ini_set('session.use_strict_mode', '1');
session_set_cookie_params(0, '/', '', false, true); // cookie inaccessible au JavaScript
session_start();
