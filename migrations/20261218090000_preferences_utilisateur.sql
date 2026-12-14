-- Préférences de l'utilisateur : langue et notifications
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
