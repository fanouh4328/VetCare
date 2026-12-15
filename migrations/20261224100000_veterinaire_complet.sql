-- Vétérinaire : symptômes, remarque/rappel et prescriptions
ALTER TABLE consultations ADD COLUMN symptomes TEXT;
ALTER TABLE consultations ADD COLUMN remarque TEXT;
ALTER TABLE consultations ADD COLUMN rappel_date TEXT;

CREATE TABLE prescriptions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    consultation_id INTEGER NOT NULL,
    medicament_id INTEGER,
    medicament_nom TEXT NOT NULL,
    dosage TEXT NOT NULL,
    frequence TEXT NOT NULL,
    duree TEXT NOT NULL,
    quantite INTEGER NOT NULL DEFAULT 1,
    valide INTEGER NOT NULL DEFAULT 0,
    utilisateur_id INTEGER,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (consultation_id)
        REFERENCES consultations(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    FOREIGN KEY (medicament_id)
        REFERENCES medicaments(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    FOREIGN KEY (utilisateur_id)
        REFERENCES utilisateurs(id)
        ON UPDATE CASCADE
        ON DELETE SET NULL
);

CREATE INDEX idx_prescriptions_consultation
    ON prescriptions(consultation_id);
