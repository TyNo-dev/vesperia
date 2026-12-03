-- Migration à exécuter UNE SEULE FOIS : ajoute le profil et les préférences
-- (photo, couleurs, affichage de l'emploi du temps) à la table utilisateurs.

USE edt_app;

ALTER TABLE utilisateurs
    ADD COLUMN prenom VARCHAR(100) NULL AFTER id,
    ADD COLUMN formation VARCHAR(150) NULL AFTER email,
    ADD COLUMN avatar VARCHAR(255) NULL AFTER formation,
    ADD COLUMN couleur_avatar VARCHAR(20) NOT NULL DEFAULT 'aurore' AFTER avatar,
    ADD COLUMN couleur_accent VARCHAR(20) NOT NULL DEFAULT 'lavande' AFTER couleur_avatar,
    ADD COLUMN afficher_weekend TINYINT(1) NOT NULL DEFAULT 1 AFTER couleur_accent,
    ADD COLUMN heure_debut_grille TINYINT NOT NULL DEFAULT 8 AFTER afficher_weekend,
    ADD COLUMN heure_fin_grille TINYINT NOT NULL DEFAULT 18 AFTER heure_debut_grille;
