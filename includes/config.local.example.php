<?php
/**
 * Exemple de configuration locale.
 *
 * Copie ce fichier en config.local.php et ne garde que les valeurs qui
 * diffèrent de includes/config.php sur ta machine.
 */

return [
    'app' => [
        'debug' => false,
    ],
    'bdd' => [
        'utilisateur'  => 'root',
        'mot_de_passe' => 'mon-mot-de-passe',
    ],
];
