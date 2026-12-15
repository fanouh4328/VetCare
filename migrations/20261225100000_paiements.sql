-- VetCare V1
-- Paiements partiels ou complets des factures
-- Base de données : SQLite

CREATE TABLE IF NOT EXISTS paiements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    facture_id INTEGER NOT NULL,
    montant REAL NOT NULL DEFAULT 0,
    date_paiement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    utilisateur_id INTEGER,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (facture_id)
        REFERENCES factures(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_paiements_facture
    ON paiements(facture_id);
