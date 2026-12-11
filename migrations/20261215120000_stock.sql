-- VetCare V1
-- Module stock de médicaments
-- Base de données : SQLite

CREATE TABLE medicaments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    description TEXT,
    quantite INTEGER NOT NULL DEFAULT 0,
    seuil_alerte INTEGER NOT NULL DEFAULT 0,
    prix REAL NOT NULL DEFAULT 0,
    date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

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

CREATE INDEX idx_mouvements_stock_medicament
    ON mouvements_stock(medicament_id);

CREATE INDEX idx_mouvements_stock_utilisateur
    ON mouvements_stock(utilisateur_id);
