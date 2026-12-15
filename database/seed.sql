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
(nom, prenom, email, mot_de_passe, role, photo)
VALUES
('Rakoto', 'Jean', 'jean.veto@vetcare.test',
 '$2y$10$jUBpVXh6faxqD/zHn9HRUeSpdSm/vpqiWR9QILu9424yLhJRj7Fk2',
 'veterinaire', 'utilisateurs/jean.png'),
('Rabe', 'Marie', 'marie.admin@vetcare.test',
 '$2y$10$jUBpVXh6faxqD/zHn9HRUeSpdSm/vpqiWR9QILu9424yLhJRj7Fk2',
 'admin', NULL),
('Secretaire', 'Demo', 'secretaire@vetcare.test',
 '$2y$10$jUBpVXh6faxqD/zHn9HRUeSpdSm/vpqiWR9QILu9424yLhJRj7Fk2',
 'secretaire', NULL);

-- Proprietaires
INSERT INTO proprietaires
(nom, prenom, telephone, email, adresse, photo)
VALUES
('Rakoto', 'Paul', '0340000001', 'paul@test.com', 'Antananarivo', 'proprietaires/paul.jpg'),
('Rabe', 'Sophie', '0340000002', 'sophie@test.com', 'Antsirabe', 'proprietaires/sophie.jpg'),
('Randria', 'Michel', '0340000003', 'michel@test.com', 'Toamasina', 'proprietaires/michel.jpg');

-- Animaux
INSERT INTO animaux
(proprietaire_id, nom, espece, race, sexe, date_naissance, photo)
VALUES
(1, 'Milo', 'Chien', 'Berger allemand', 'Mâle', '2022-03-15', 'animaux/milo.jpg'),
(1, 'Luna', 'Chat', 'Persan', 'Femelle', '2023-06-20', 'animaux/luna.jpg'),
(2, 'Max', 'Chien', 'Labrador', 'Mâle', '2021-11-10', 'animaux/max.jpg'),
(3, 'Coco', 'Oiseau', 'Perroquet', 'Femelle', '2024-01-05', 'animaux/coco.jpg');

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

-- Medicaments
INSERT INTO medicaments
(nom, description, quantite, seuil_alerte, prix)
VALUES
('Paracétamol 500 mg', 'Boîte de 20 comprimés', 18, 5, 500.00),
('Amoxicilline 250 mg', 'Antibiotique, boîte de 16 gélules', 3, 5, 1500.00),
('Vermifuge chien', 'Comprimés, traitement interne', 0, 2, 800.00),
('Méloxicam 1 mg', 'Anti-inflammatoire, flacon 10 ml', 12, 4, 2500.00),
('Sérum physiologique', 'Flacon 250 ml', 25, 10, 1200.00),
('Collyre antibiotique', 'Pommade ophtalmique 5 g', 2, 3, 3000.00);

-- Mouvements de stock
INSERT INTO mouvements_stock
(medicament_id, type, quantite, date_mouvement, utilisateur_id)
VALUES
(1, 'entree', 20, '2026-12-10 08:30:00', 1),
(1, 'sortie', 2, '2026-12-11 10:15:00', 1),
(2, 'entree', 10, '2026-12-10 08:35:00', 2),
(2, 'sortie', 7, '2026-12-11 11:00:00', 1),
(3, 'sortie', 4, '2026-12-09 15:20:00', 1),
(6, 'entree', 6, '2026-12-10 09:00:00', 2),
(6, 'sortie', 4, '2026-12-11 14:45:00', 1);

COMMIT;
