-- VetCare V1
-- Vérification de l'adresse e-mail des comptes
-- Base de données : SQLite

ALTER TABLE utilisateurs ADD COLUMN email_verifie_at TEXT;

ALTER TABLE utilisateurs ADD COLUMN email_en_attente TEXT;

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
