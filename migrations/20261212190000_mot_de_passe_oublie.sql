-- VetCare V1
-- Jetons de réinitialisation du mot de passe (mot de passe oublié)
-- Base de données : SQLite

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

CREATE INDEX idx_jetons_mot_de_passe_email
    ON jetons_mot_de_passe(email, date_creation);
