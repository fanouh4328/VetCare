-- VetCare V1
-- Facturation : factures et lignes de facture

CREATE TABLE factures (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    numero TEXT NOT NULL UNIQUE,
    consultation_id INTEGER,
    proprietaire_id INTEGER,
    date_facture TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total REAL NOT NULL DEFAULT 0,
    statut TEXT NOT NULL DEFAULT 'brouillon',
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (consultation_id)
        REFERENCES consultations(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    FOREIGN KEY (proprietaire_id)
        REFERENCES proprietaires(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);

CREATE TABLE lignes_facture (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    facture_id INTEGER NOT NULL,
    description TEXT NOT NULL,
    quantite INTEGER NOT NULL DEFAULT 1,
    prix_unitaire REAL NOT NULL DEFAULT 0,
    total REAL NOT NULL DEFAULT 0,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (facture_id)
        REFERENCES factures(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

CREATE INDEX idx_factures_consultation
    ON factures(consultation_id);

CREATE INDEX idx_lignes_facture_facture
    ON lignes_facture(facture_id);
