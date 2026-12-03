-- Base de données pour l'application d'emploi du temps
-- A exécuter dans phpMyAdmin (ou via l'onglet SQL) pour une installation neuve.
-- Base existante : applique plutôt les fichiers de database/migrations/ (voir README.md)

CREATE DATABASE IF NOT EXISTS edt_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edt_app;

-- Comptes utilisateurs
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prenom VARCHAR(100) NULL,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    formation VARCHAR(150) NULL,
    avatar VARCHAR(255) NULL,
    couleur_avatar VARCHAR(20) NOT NULL DEFAULT 'aurore',
    couleur_accent VARCHAR(20) NOT NULL DEFAULT 'lavande',
    theme VARCHAR(10) NOT NULL DEFAULT 'auto',
    afficher_weekend TINYINT(1) NOT NULL DEFAULT 1,
    heure_debut_grille TINYINT NOT NULL DEFAULT 8,
    heure_fin_grille TINYINT NOT NULL DEFAULT 18,
    mot_de_passe VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Modules personnalisés (ex: séances de sport réutilisables)
CREATE TABLE IF NOT EXISTS modules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    nom VARCHAR(100) NOT NULL,
    description TEXT NULL,
    duree_minutes INT NULL,
    programme TEXT NULL,
    categorie VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- Créneaux de l'emploi du temps (cours, module ou créneau libre)
CREATE TABLE IF NOT EXISTS creneaux (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    jour ENUM('lundi','mardi','mercredi','jeudi','vendredi','samedi','dimanche') NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    type ENUM('cours','module','libre') NOT NULL DEFAULT 'libre',
    matiere VARCHAR(100) NULL,
    module_id INT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE SET NULL
);
