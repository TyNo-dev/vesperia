-- Migration à exécuter UNE SEULE FOIS sur une base edt_app existante
-- (base neuve : utilise directement database/schema.sql)

USE edt_app;

CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE modules ADD COLUMN utilisateur_id INT NULL AFTER id;
ALTER TABLE creneaux ADD COLUMN utilisateur_id INT NULL AFTER id;

-- Ajoute les clés étrangères (à ignorer si elles existent déjà et renvoient une erreur)
ALTER TABLE modules ADD CONSTRAINT fk_modules_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE;
ALTER TABLE creneaux ADD CONSTRAINT fk_creneaux_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE;

-- Note : tes cours/modules existants auront utilisateur_id = NULL.
-- Ils seront automatiquement rattachés au premier compte que tu crées via la page d'inscription.
