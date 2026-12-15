-- VetCare V1
-- Module rendez-vous

CREATE TABLE rendez_vous (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    animal_id INTEGER NOT NULL,
    proprietaire_id INTEGER NOT NULL,
    veterinaire_id INTEGER,
    date_rdv TEXT NOT NULL,
    statut TEXT NOT NULL DEFAULT 'demande',
    motif TEXT,
    notes TEXT,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (animal_id)
        REFERENCES animaux(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    FOREIGN KEY (proprietaire_id)
        REFERENCES proprietaires(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    FOREIGN KEY (veterinaire_id)
        REFERENCES utilisateurs(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);

CREATE INDEX idx_rendez_vous_date
    ON rendez_vous(date_rdv);

CREATE INDEX idx_rendez_vous_statut
    ON rendez_vous(statut);

CREATE INDEX idx_rendez_vous_veterinaire
    ON rendez_vous(veterinaire_id);