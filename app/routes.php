<?php
/**
 * Toutes les pages de l'application.
 *
 *     $routes->get('nom/de/la/route', 'NomController@methode');
 *
 * L'adresse d'une route s'obtient avec url('nom/de/la/route').
 * Par défaut une route demande d'être connecté ; ['public' => true] la rend accessible à tous.
 * Les routes POST vérifient automatiquement le jeton CSRF (champ_csrf() dans le formulaire).
 *
 * @var App\Core\Router $routes
 */

// Connexion
$routes->get('connexion', 'AuthController@formulaireConnexion', ['public' => true]);
$routes->post('connexion', 'AuthController@connexion', ['public' => true]);
$routes->get('inscription', 'AuthController@formulaireInscription', ['public' => true]);
$routes->post('inscription', 'AuthController@inscription', ['public' => true]);
$routes->post('deconnexion', 'AuthController@deconnexion');

// Emploi du temps
$routes->get('planning', 'PlanningController@index');
$routes->post('planning/deplacer', 'PlanningController@deplacer');

// Créneaux
$routes->get('creneaux/ajouter', 'CreneauController@formulaireAjout');
$routes->post('creneaux/ajouter', 'CreneauController@ajouter');
$routes->get('creneaux/modifier', 'CreneauController@formulaireModification');
$routes->post('creneaux/modifier', 'CreneauController@modifier');
$routes->post('creneaux/supprimer', 'CreneauController@supprimer');

// Modules
$routes->get('modules', 'ModuleController@liste');
$routes->get('modules/ajouter', 'ModuleController@formulaireAjout');
$routes->post('modules/ajouter', 'ModuleController@ajouter');
$routes->get('modules/modifier', 'ModuleController@formulaireModification');
$routes->post('modules/modifier', 'ModuleController@modifier');
$routes->post('modules/dupliquer', 'ModuleController@dupliquer');
$routes->post('modules/supprimer', 'ModuleController@supprimer');

// Import
$routes->get('import', 'ImportController@formulaireCode');
$routes->post('import', 'ImportController@analyserCode');
$routes->get('import/photo', 'ImportController@formulairePhoto');
$routes->post('import/photo', 'ImportController@analyserPhoto');
$routes->get('import/verifier', 'ImportController@verification');
$routes->post('import/verifier', 'ImportController@valider');

// Profil
$routes->get('profil', 'ProfilController@index');
$routes->post('profil/photo', 'ProfilController@envoyerPhoto');
$routes->post('profil/photo/supprimer', 'ProfilController@supprimerPhoto');
$routes->post('profil/couleur-avatar', 'ProfilController@couleurAvatar');
$routes->post('profil/infos', 'ProfilController@infos');
$routes->post('profil/personnalisation', 'ProfilController@personnalisation');
$routes->post('profil/theme', 'ProfilController@theme'); // bouton soleil/lune (JSON)
$routes->post('profil/mot-de-passe', 'ProfilController@motDePasse');
$routes->post('profil/supprimer', 'ProfilController@supprimerCompte');
