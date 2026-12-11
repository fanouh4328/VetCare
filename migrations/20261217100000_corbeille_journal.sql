-- VetCare V1
-- Corbeille (suppression logique) et journal des actions
-- Base de données : SQLite

ALTER TABLE proprietaires ADD COLUMN deleted_at TEXT;

ALTER TABLE medicaments ADD COLUMN deleted_at TEXT;

CREATE TABLE journal_actions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    utilisateur_id INTEGER,
    action TEXT NOT NULL,
    entite TEXT NOT NULL,
    entite_id INTEGER NOT NULL,
    details TEXT,
    date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_journal_actions_entite
    ON journal_actions(entite, entite_id);
