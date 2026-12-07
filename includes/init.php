<?php
/**
 * À inclure tout en haut de chaque page :
 *
 *     require 'includes/init.php';
 *
 * Ce fichier :
 *  - charge la configuration, les fonctions et les classes ;
 *  - démarre la session ;
 *  - renvoie vers connexion.php si personne n'est connecté
 *    (sauf si la page écrit $pagePublique = true; avant le require) ;
 *  - vérifie le jeton de sécurité de chaque formulaire envoyé (POST) ;
 *  - prépare $moi : l'utilisateur connecté.
 */

define('RACINE', dirname(__DIR__));

$GLOBALS['config'] = require __DIR__ . '/config.php';
require __DIR__ . '/fonctions.php';

// Les classes (Creneau, Planning…) sont chargées automatiquement depuis includes/
spl_autoload_register(function ($classe) {
    $fichier = __DIR__ . '/' . $classe . '.php';
    if (is_file($fichier)) {
        require $fichier;
    }
});

date_default_timezone_set(config('app.fuseau'));
mb_internal_encoding('UTF-8');

// --- Erreurs : toute erreur PHP affiche une page d'erreur propre ---
error_reporting(E_ALL);
ini_set('display_errors', config('app.debug') ? '1' : '0');
set_error_handler(function ($niveau, $message, $fichier, $ligne) {
    if (error_reporting() & $niveau) {
        throw new ErrorException($message, 0, $niveau, $fichier, $ligne);
    }
    return false;
});
set_exception_handler(function ($e) {
    error_log((string) $e);
    page_erreur(500, config('app.debug')
        ? get_class($e) . ' : ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')'
        : "Une erreur inattendue est survenue. Réessaie dans un instant.");
});

// La page est gardée en mémoire jusqu'à la fin : on peut encore rediriger
// ou afficher une page d'erreur même après avoir commencé le HTML.
ob_start();

// --- Session : cookie inaccessible au JavaScript, identifiants non devinables ---
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(0, '/', '', false, true);
session_start();

// --- Connexion obligatoire ---
if (empty($pagePublique) && !est_connecte()) {
    if (attend_json()) {
        json(['succes' => false, 'erreur' => 'Non connecté'], 401);
    }
    rediriger('connexion.php');
}

// --- Formulaires : jeton de sécurité obligatoire ---
if (est_post()) {
    verifier_jeton();
}

$moi = utilisateur_connecte();

// Compte supprimé entre-temps : on ferme la session
if (est_connecte() && !$moi) {
    deconnecter();
    rediriger('connexion.php');
}
