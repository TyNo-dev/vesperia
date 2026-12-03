<?php
/**
 * Point d'entrée unique de l'application : toutes les pages passent par ici.
 *
 *   index.php                         -> emploi du temps
 *   index.php?r=creneaux/modifier&id=3 -> route "creneaux/modifier" (voir app/routes.php)
 */

require __DIR__ . '/app/bootstrap.php';

$application = new App\Core\Application();
$application->traiter(App\Core\Request::depuisGlobales())->envoyer();
