<?php

declare(strict_types=1);

namespace Tests\Support;

use flight\database\SimplePdo;

/**
 * In-memory SQLite database with the VetCare schema and a minimal fixture set.
 *
 * Fixtures:
 *   - utilisateurs : id 1 = Rakoto Jean (vétérinaire)
 *   - proprietaires : id 1 = Rakoto Paul
 *   - animaux      : id 1 = Milo (Chien, propriétaire 1)
 */
trait VetCareDatabase
{
    private function createVetCareDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');

        $db->exec(
            'CREATE TABLE utilisateurs (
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
            )'
        );

        $db->exec(
            'CREATE TABLE preferences_utilisateur (
                utilisateur_id INTEGER PRIMARY KEY,
                langue TEXT NOT NULL DEFAULT \'fr\',
                notifications INTEGER NOT NULL DEFAULT 1,
                date_modification TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $db->exec(
            'CREATE TABLE proprietaires (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                telephone TEXT,
                email TEXT,
                adresse TEXT,
                photo TEXT,
                deleted_at TEXT,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $db->exec(
            'CREATE TABLE animaux (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                proprietaire_id INTEGER NOT NULL,
                nom TEXT NOT NULL,
                espece TEXT NOT NULL,
                race TEXT,
                sexe TEXT,
                date_naissance TEXT,
                photo TEXT,
                deleted_at TEXT,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $db->exec(
            'CREATE TABLE consultations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                animal_id INTEGER NOT NULL,
                utilisateur_id INTEGER NOT NULL,
                date_consultation TEXT NOT NULL,
                motif TEXT NOT NULL,
                symptomes TEXT,
                diagnostic TEXT,
                traitement TEXT,
                notes TEXT,
                remarque TEXT,
                rappel_date TEXT,
                prix REAL NOT NULL DEFAULT 0,
                statut TEXT NOT NULL DEFAULT \'en_attente\',
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $db->exec(
            'CREATE TABLE medicaments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                description TEXT,
                quantite INTEGER NOT NULL DEFAULT 0,
                seuil_alerte INTEGER NOT NULL DEFAULT 0,
                prix REAL NOT NULL DEFAULT 0,
                deleted_at TEXT,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $db->exec(
            'CREATE TABLE mouvements_stock (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                medicament_id INTEGER NOT NULL,
                type TEXT NOT NULL,
                quantite INTEGER NOT NULL,
                date_mouvement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                utilisateur_id INTEGER NOT NULL
            )'
        );

        $db->exec(
            'CREATE TABLE journal_actions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                utilisateur_id INTEGER,
                action TEXT NOT NULL,
                entite TEXT NOT NULL,
                entite_id INTEGER NOT NULL,
                details TEXT,
                date_action TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $db->exec(
            'CREATE TABLE rendez_vous (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                animal_id INTEGER NOT NULL,
                proprietaire_id INTEGER NOT NULL,
                veterinaire_id INTEGER,
                date_rdv TEXT NOT NULL,
                statut TEXT NOT NULL DEFAULT \'demande\',
                motif TEXT,
                notes TEXT,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $db->exec(
            'CREATE TABLE prescriptions (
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
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $db->exec(
            'CREATE TABLE factures (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                numero TEXT NOT NULL UNIQUE,
                consultation_id INTEGER,
                proprietaire_id INTEGER,
                date_facture TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                total REAL NOT NULL DEFAULT 0,
                statut TEXT NOT NULL DEFAULT \'brouillon\',
                mode_paiement TEXT NOT NULL DEFAULT \'especes\',
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $db->exec(
            'CREATE TABLE lignes_facture (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                facture_id INTEGER NOT NULL,
                description TEXT NOT NULL,
                quantite INTEGER NOT NULL DEFAULT 1,
                prix_unitaire REAL NOT NULL DEFAULT 0,
                total REAL NOT NULL DEFAULT 0,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $db->exec(
            'CREATE TABLE paiements (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                facture_id INTEGER NOT NULL,
                montant REAL NOT NULL DEFAULT 0,
                date_paiement TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                mode_paiement TEXT NOT NULL DEFAULT \'especes\',
                utilisateur_id INTEGER,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $db->exec(
            'CREATE TABLE jetons_mot_de_passe (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                utilisateur_id INTEGER NOT NULL,
                jeton_hash TEXT NOT NULL UNIQUE,
                email TEXT NOT NULL,
                expire_at TEXT NOT NULL,
                utilise_at TEXT,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $db->exec(
            'CREATE TABLE jetons_verification_email (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                utilisateur_id INTEGER NOT NULL,
                jeton_hash TEXT NOT NULL UNIQUE,
                email TEXT NOT NULL,
                expire_at TEXT NOT NULL,
                utilise_at TEXT,
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $db->exec(
            "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role)
             VALUES ('Rakoto', 'Jean', 'jean.veto@vetcare.test', 'hash', 'veterinaire')"
        );

        $db->exec(
            "INSERT INTO proprietaires (nom, prenom, telephone, email, adresse)
             VALUES ('Rakoto', 'Paul', '0340000001', 'paul@test.com', 'Antananarivo')"
        );

        $db->exec(
            "INSERT INTO animaux (proprietaire_id, nom, espece, race, sexe, date_naissance)
             VALUES (1, 'Milo', 'Chien', 'Berger allemand', 'Mâle', '2022-03-15')"
        );

        return $db;
    }

    private function addAnimal(
        SimplePdo $db,
        int $proprietaireId = 1,
        string $nom = 'Luna',
        string $espece = 'Chat',
        string $race = 'Persan',
        string $sexe = 'Femelle',
        string $dateNaissance = '2023-06-20'
    ): int {
        $db->runQuery(
            'INSERT INTO animaux (proprietaire_id, nom, espece, race, sexe, date_naissance)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$proprietaireId, $nom, $espece, $race, $sexe, $dateNaissance]
        );

        return (int) $db->lastInsertId();
    }

    private function addMedicament(
        SimplePdo $db,
        string $nom = 'Paracétamol',
        int $quantite = 20,
        int $seuilAlerte = 5,
        float $prix = 500.0
    ): int {
        $db->runQuery(
            'INSERT INTO medicaments (nom, description, quantite, seuil_alerte, prix)
             VALUES (?, ?, ?, ?, ?)',
            [$nom, 'Boîte de comprimés', $quantite, $seuilAlerte, $prix]
        );

        return (int) $db->lastInsertId();
    }

    private function addMouvementStock(
        SimplePdo $db,
        int $medicamentId = 1,
        int $utilisateurId = 1,
        string $type = 'entree',
        int $quantite = 5,
        string $date = '2026-12-15 09:00:00'
    ): void {
        $db->runQuery(
            'INSERT INTO mouvements_stock (medicament_id, type, quantite, date_mouvement, utilisateur_id)
             VALUES (?, ?, ?, ?, ?)',
            [$medicamentId, $type, $quantite, $date, $utilisateurId]
        );
    }

    private function addConsultation(
        SimplePdo $db,
        int $animalId = 1,
        int $utilisateurId = 1,
        string $date = '2026-12-01 09:00:00',
        string $motif = 'Vaccination',
        string $statut = 'en_attente'
    ): void {
        $db->runQuery(
            'INSERT INTO consultations (animal_id, utilisateur_id, date_consultation, motif, statut)
             VALUES (?, ?, ?, ?, ?)',
            [$animalId, $utilisateurId, $date, $motif, $statut]
        );
    }
}
