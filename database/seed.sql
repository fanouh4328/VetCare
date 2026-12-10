-- ==========================================
-- VETCARE : DONNEES DE TEST
-- Mot de passe de test : password123
-- ==========================================

PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- Posts
INSERT INTO posts (title, content, created_at, updated_at)
VALUES
('Hello Flight', 'Your first post from the skeleton migration.',
 datetime('now'), datetime('now')),
('Build something great',
 'Inject SimplePdo, use ActiveRecord, render with Twig.',
 datetime('now'), datetime('now'));

-- Utilisateurs
INSERT INTO utilisateurs
(nom, prenom, email, mot_de_passe, role)
VALUES
('Rakoto', 'Jean', 'jean.veto@vetcare.test',
 '$2y$10$jUBpVXh6faxqD/zHn9HRUeSpdSm/vpqiWR9QILu9424yLhJRj7Fk2',
 'veterinaire'),
('Rabe', 'Marie', 'marie.admin@vetcare.test',
 '$2y$10$jUBpVXh6faxqD/zHn9HRUeSpdSm/vpqiWR9QILu9424yLhJRj7Fk2',
 'admin');

-- Proprietaires
INSERT INTO proprietaires
(nom, prenom, telephone, email, adresse)
VALUES
('Rakoto', 'Paul', '0340000001', 'paul@test.com', 'Antananarivo'),
('Rabe', 'Sophie', '0340000002', 'sophie@test.com', 'Antsirabe'),
('Randria', 'Michel', '0340000003', 'michel@test.com', 'Toamasina');

-- Animaux
INSERT INTO animaux
(proprietaire_id, nom, espece, race, sexe, date_naissance)
VALUES
(1, 'Milo', 'Chien', 'Berger allemand', 'Mâle', '2022-03-15'),
(1, 'Luna', 'Chat', 'Persan', 'Femelle', '2023-06-20'),
(2, 'Max', 'Chien', 'Labrador', 'Mâle', '2021-11-10'),
(3, 'Coco', 'Oiseau', 'Perroquet', 'Femelle', '2024-01-05');

-- Consultations
INSERT INTO consultations
(animal_id, utilisateur_id, date_consultation,
 motif, diagnostic, traitement, notes)
VALUES
(1, 1, '2026-12-01 09:00:00',
 'Vaccination', 'Animal en bonne santé',
 'Vaccin effectué', 'Prochaine visite dans un an'),
(2, 1, '2026-12-02 10:30:00',
 'Contrôle général', 'Bonne santé',
 'Aucun traitement', 'Contrôle normal'),
(3, 2, '2026-12-03 14:00:00',
 'Problème digestif', 'Trouble digestif léger',
 'Suivi vétérinaire', 'Revoir dans quelques jours');

COMMIT;
