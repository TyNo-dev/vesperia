-- Migration à exécuter UNE SEULE FOIS : thème d'affichage choisi dans le profil.
-- Valeurs : 'clair', 'sombre' ou 'auto' (suit le réglage de l'appareil).

USE edt_app;

ALTER TABLE utilisateurs
    ADD COLUMN theme VARCHAR(10) NOT NULL DEFAULT 'auto' AFTER couleur_accent;
