
    
  
-- VetCare V1
-- Création des tables principales
-- Base de données : SQLite

CREATE TABLE utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    mot_de_passe TEXT NOT NULL,
    role TEXT NOT NULL,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE proprietaires (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    telephone TEXT,
    email TEXT,
    adresse TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE animaux (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    proprietaire_id INTEGER NOT NULL,
    nom TEXT NOT NULL,
    espece TEXT NOT NULL,
    race TEXT,
    sexe TEXT,
    date_naissance TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (proprietaire_id)
        REFERENCES proprietaires(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

CREATE TABLE consultations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    animal_id INTEGER NOT NULL,
    utilisateur_id INTEGER NOT NULL,
    date_consultation TEXT NOT NULL,
    motif TEXT NOT NULL,
    diagnostic TEXT,
    traitement TEXT,
    notes TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (animal_id)
        REFERENCES animaux(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- Index pour accélérer les recherches liées aux relations
CREATE INDEX idx_animaux_proprietaire
    ON animaux(proprietaire_id);

CREATE INDEX idx_consultations_animal
    ON consultations(animal_id);

CREATE INDEX idx_consultations_utilisateur
    ON consultations(utilisateur_id);

