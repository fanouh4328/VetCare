-- ==========================================
-- VETCARE : STRUCTURE DE LA BASE DE DONNEES
-- SQLite
-- ==========================================

PRAGMA foreign_keys = ON;

-- Table de suivi des migrations
CREATE TABLE _migrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    applied_at TEXT NOT NULL
);

-- Posts FlightPHP
CREATE TABLE posts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    content TEXT,
    created_at TEXT,
    updated_at TEXT
);

-- Utilisateurs
CREATE TABLE utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    mot_de_passe TEXT NOT NULL,
    role TEXT NOT NULL,
    photo TEXT,
    email_verifie_at TEXT,
    email_en_attente TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Proprietaires
CREATE TABLE proprietaires (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    telephone TEXT,
    email TEXT,
    adresse TEXT,
    photo TEXT,
    deleted_at TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Animaux
CREATE TABLE animaux (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    proprietaire_id INTEGER NOT NULL,
    nom TEXT NOT NULL,
    espece TEXT NOT NULL,
    race TEXT,
    sexe TEXT,
    date_naissance TEXT,
    photo TEXT,
    deleted_at TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (proprietaire_id)
        REFERENCES proprietaires(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- Consultations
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

-- Medicaments
CREATE TABLE medicaments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    description TEXT,
    quantite INTEGER NOT NULL DEFAULT 0,
    seuil_alerte INTEGER NOT NULL DEFAULT 0,
    prix REAL NOT NULL DEFAULT 0,
    deleted_at TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Mouvements de stock
CREATE TABLE mouvements_stock (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    medicament_id INTEGER NOT NULL,
    type TEXT NOT NULL,
    quantite INTEGER NOT NULL,
    date_mouvement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    utilisateur_id INTEGER NOT NULL,
    FOREIGN KEY (medicament_id)
        REFERENCES medicaments(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- Journal des actions sensibles
CREATE TABLE journal_actions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,
    action TEXT NOT NULL,
    entite TEXT NOT NULL,
    entite_id INTEGER NOT NULL,
    details TEXT,
    date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Jetons de réinitialisation du mot de passe
CREATE TABLE jetons_mot_de_passe (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    jeton_hash TEXT NOT NULL UNIQUE,
    email TEXT NOT NULL,
    expire_at TEXT NOT NULL,
    utilise_at TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

-- Index
CREATE INDEX idx_animaux_proprietaire
    ON animaux(proprietaire_id);

CREATE INDEX idx_consultations_animal
    ON consultations(animal_id);

CREATE INDEX idx_consultations_utilisateur
    ON consultations(utilisateur_id);

CREATE INDEX idx_mouvements_stock_medicament
    ON mouvements_stock(medicament_id);

CREATE INDEX idx_mouvements_stock_utilisateur
    ON mouvements_stock(utilisateur_id);

CREATE INDEX idx_journal_actions_entite
    ON journal_actions(entite, entite_id);

CREATE INDEX idx_jetons_mot_de_passe_email
    ON jetons_mot_de_passe(email, date_creation);

-- Jetons de vérification de l'adresse e-mail
CREATE TABLE jetons_verification_email (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER NOT NULL,
    jeton_hash TEXT NOT NULL UNIQUE,
    email TEXT NOT NULL,
    expire_at TEXT NOT NULL,
    utilise_at TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

CREATE INDEX idx_jetons_verification_email_email
    ON jetons_verification_email(email, date_creation);

-- Preferences de l'utilisateur : langue et notifications
CREATE TABLE preferences_utilisateur (
    utilisateur_id INTEGER PRIMARY KEY,
    langue TEXT NOT NULL DEFAULT 'fr',
    notifications INTEGER NOT NULL DEFAULT 1,
    date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

-- Migrations deja integrees dans ce schema
INSERT INTO _migrations (name, applied_at) VALUES
('20240803000000_create_posts.sql', CURRENT_TIMESTAMP),
('20261207220000_creation_tables_vetcare.sql', CURRENT_TIMESTAMP),
('20261215120000_stock.sql', CURRENT_TIMESTAMP),
('20261216100000_photos.sql', CURRENT_TIMESTAMP),
('20261217100000_corbeille_journal.sql', CURRENT_TIMESTAMP),
('20261217170000_corbeille_animaux.sql', CURRENT_TIMESTAMP),
('20261212190000_mot_de_passe_oublie.sql', CURRENT_TIMESTAMP),
('20261212200000_verification_email.sql', CURRENT_TIMESTAMP),
('20261218090000_preferences_utilisateur.sql', CURRENT_TIMESTAMP);
