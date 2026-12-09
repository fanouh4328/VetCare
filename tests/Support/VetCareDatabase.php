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
                date_creation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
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
                diagnostic TEXT,
                traitement TEXT,
                notes TEXT,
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

    private function addConsultation(
        SimplePdo $db,
        int $animalId = 1,
        int $utilisateurId = 1,
        string $date = '2026-12-01 09:00:00',
        string $motif = 'Vaccination'
    ): void {
        $db->runQuery(
            'INSERT INTO consultations (animal_id, utilisateur_id, date_consultation, motif)
             VALUES (?, ?, ?, ?)',
            [$animalId, $utilisateurId, $date, $motif]
        );
    }
}
