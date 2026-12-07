<?php
/**
 * Déconnexion (bouton du menu, envoyé en POST avec le jeton de sécurité).
 */
require 'includes/init.php';

if (est_post()) {
    deconnecter();
}
rediriger('connexion.php');
