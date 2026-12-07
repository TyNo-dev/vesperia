<?php
/**
 * Configuration par défaut de l'application.
 *
 * Ne modifie pas ce fichier pour ta machine : crée plutôt includes/config.local.php
 * (voir config.local.example.php). Ses valeurs remplacent celles d'ici et il
 * n'est pas destiné à être partagé (mots de passe, chemins locaux…).
 */

$config = [
    'app' => [
        'nom'     => 'Vesperia', // nom affiché partout (logo, titre des onglets)
        'fuseau'  => 'Europe/Paris',
        // true : affiche le détail des erreurs PHP dans la page (à désactiver en production)
        'debug'   => true,
    ],

    'bdd' => [
        'hote'         => '127.0.0.1',
        'base'         => 'edt_app',
        'utilisateur'  => 'root',
        'mot_de_passe' => '',
    ],

    'import' => [
        // Exécutable Tesseract OCR, utilisé par l'import par photo
        'tesseract' => 'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
    ],

    'avatars' => [
        'dossier'      => 'uploads/avatars', // relatif à la racine du projet
        'taille'       => 256,               // côté en pixels de l'image enregistrée
        'poids_max'    => 5 * 1024 * 1024,   // 5 Mo
        'dimension_max'=> 6000,              // pixels
    ],

    'planning' => [
        'px_par_heure' => 64, // hauteur d'une heure dans la grille de la semaine
        'pas_minutes'  => 15, // pas du glisser-déposer
    ],
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}

return $config;
