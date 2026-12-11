# To do Final — Binôme VetCare

| Élément | Valeur |
|---|---|
| Projet | VetCare — gestion de clinique vétérinaire |
| Membre 1 | Mihantsa — ETU 4252 |
| Membre 2 | Fanouellah — ETU 4328 |
| Dernier commit connu | `bc61427` (Mise à jour des documents d'avancement) |
| État vérifié le 11/12/2026 | `composer test` → OK (83 tests, 170 assertions) · `composer analyse` → 0 erreur · connexion `jean.veto@vetcare.test` / `password123` → OK · historique des consultations vu dans le navigateur (fiches Milo et Coco) |

---

# A. Règle n° 1 : un fichier a UN SEUL propriétaire

Le but : deux personnes ne modifient jamais le même fichier. Git ne peut donc pas produire de conflit.

## A.1 Mihantsa (ETU 4252) — base, propriétaires, fichiers communs

| Fichier / dossier | Rôle |
|---|---|
| `app/config/routes.php` | **seul à ajouter des routes** |
| `app/views/layout.twig` | menu, titre, langue, styles de base |
| `database/schema.sql` | structure de la base |
| `database/seed.sql`, `database/donnees_test.sql` | données de test |
| `migrations/*` | nouveaux fichiers SQL |
| `app/Model/Proprietaire.php` | modèle propriétaire |
| `app/Controller/ProprietaireController.php` | contrôleur propriétaire |
| `app/views/proprietaires/*.twig` | vues propriétaires |
| `tests/Unit/ProprietaireControllerTest.php` | tests propriétaires |
| `README.md` | documentation |
| `To do Final.md` | ce fichier |

## A.2 Fanouellah (ETU 4328) — animaux, consultations, interface

| Fichier / dossier | Rôle |
|---|---|
| `app/Model/Animal.php`, `app/Model/Consultation.php` | modèles |
| `app/Controller/AnimalController.php` | contrôleur animaux |
| `app/Controller/ConsultationController.php` | contrôleur consultations |
| `app/views/animals/*.twig` | vues animaux |
| `app/views/consultations/*.twig` | vues consultations |
| `app/Controller/HomeController.php` | accueil / tableau de bord |
| `app/views/welcome.twig` | page d'accueil |
| `tests/Unit/AnimalControllerTest.php`, `tests/Unit/ConsultationControllerTest.php` | tests |
| Tout nouveau dossier `app/views/animaux_*`, `app/views/rendez_vous/*` | ses pages |

## A.3 Fichiers figés (personne n'y touche sans accord des deux)

- `app/config/bootstrap.php`, `app/config/services.php`, `app/config/config.php`
- `app/Middleware/*` (sauf décision commune)
- `app/views/vetcare/_ui.twig`, `_ariane.twig`, `_flash.twig`
- `composer.json`, `phpstan.neon.dist`

Si un style manque dans `_ui.twig` : on le met dans le `<style>` de sa propre page, dans son `{% block head %}`.

## A.4 Le seul point de contact : les routes

Fanouellah ne modifie pas `routes.php`. Quand il a besoin d'une route :

1. Il crée sa méthode de contrôleur et sa vue.
2. Il envoie à Mihantsa les lignes exactes à ajouter, par exemple :
   ```
   $router->get('/animaux/@id:[0-9]+/historique', [AnimalController::class, 'historique']);
   ```
3. Mihantsa ajoute les lignes et fait un commit.

Pour limiter les allers-retours : **grouper les demandes de routes une fois par séance**.

Même règle pour `layout.twig` : c'est Mihantsa qui ajoute un lien de menu.

---

# B. Règles Git (à faire une fois, puis respecter)

- [ ] Créer deux branches : `4252-mihantsa` et `4328-fanouellah`.
- [ ] Chacun travaille **toujours** sur sa branche, jamais sur `main` directement.
- [ ] `git pull` avant de commencer une séance.
- [ ] Faire des commits petits et fréquents, un commit = une tâche.
- [ ] **Ne jamais faire `git add .`** : ajouter seulement ses propres fichiers (`git add app/views/animals/`).
- [ ] Merger sur `main` seulement quand `composer test` passe.
- [ ] Ne jamais modifier un fichier qui n'est pas à soi (voir tableau A).
- [ ] Si un conflit arrive quand même : ne pas forcer, appeler l'autre et décider ensemble.

---

# C. Travail de Mihantsa — ETU 4252

## Phase 1 — Interface commune (à faire en premier, seul)

- [ ] `layout.twig` : remplacer « FlightPHP » par « VetCare ».
- [ ] `layout.twig` : menu = Accueil · Propriétaires · Animaux · Consultations.
- [ ] `layout.twig` : retirer les liens Home / Posts / API.
- [ ] `layout.twig` : passer `lang="en"` à `lang="fr"`.
- [ ] `layout.twig` : garder « Mon profil » et le bouton « Déconnexion ».
- [ ] Créer la page 404 : `app/views/errors/404.twig` (nouveau fichier, à lui).
- [ ] Ajouter la route de secours (`$router->map('/*', ...)`) en dernier dans `routes.php`.
- [ ] Vérifier que le vétérinaire voit les bons liens.
- [ ] `README.md` : installation, lancement, création de la base, comptes de test.

## Phase 2 — Base de données et propriétaires

- [ ] Vérifier `migrations/20261207220000_creation_tables_vetcare.sql` et `database/schema.sql` : même structure.
- [ ] Décider le sort de la table `posts` (retirer ou garder).
- [ ] Documenter la commande de recréation de la base.
- [ ] Tester depuis un dossier vide : `php runway migrate` + import du `seed.sql`.
- [ ] Propriétaires : export CSV de la liste (optionnel, selon cahier des charges).
- [ ] Compléter `tests/Unit/ProprietaireControllerTest.php` après chaque ajout.

## Phase 3 — Module stock de médicaments (module entier, fichiers neufs)

> À commencer seulement si le cahier des charges le demande.

- [ ] Table `medicaments` (nom, description, quantité, seuil d'alerte, prix).
- [ ] Table `mouvements_stock` (medicament_id, type entrée/sortie, quantité, date, utilisateur_id).
- [ ] Nouvelle migration : `migrations/20261215xxxxxx_stock.sql`.
- [ ] `app/Model/Medicament.php`, `MouvementStock.php`.
- [ ] `app/Controller/MedicamentController.php`.
- [ ] Vues : `app/views/medicaments/index.twig`, `create.twig`, `edit.twig`, `show.twig`.
- [ ] Alerte visuelle quand la quantité est sous le seuil.
- [ ] Ajouter les routes dans `routes.php` (c'est son fichier).
- [ ] Tests : `tests/Unit/MedicamentControllerTest.php`.

---

# D. Travail de Fanouellah — ETU 4328

> Tâche 1 terminée le 11/12/2026 : historique des consultations sur la fiche animal (code, tests, rendu vérifié). Les 3 fichiers modifiés (`AnimalController.php`, `animals/show.twig`, `AnimalControllerTest.php`) ne sont **pas encore commités**.

## Phase 1 — Ce qui ne demande aucune migration (à faire tout de suite)

- [x] **Fiche animal** : ajouter le tableau « Historique des consultations » dans `app/views/animals/show.twig`.
- [x] `AnimalController::show()` : charger les consultations de l'animal (jointure sur le vétérinaire).
- [x] Fil d'Ariane sur `animals/show.twig` (même modèle que la liste).
- [ ] Fil d'Ariane sur `consultations/show.twig` (la liste l'a déjà, la fiche non).
- [ ] Confirmation avant suppression d'un animal (`animals/index.twig`, `animals/show.twig`).
- [ ] Confirmation avant suppression d'une consultation (`consultations/index.twig`, `consultations/show.twig`).
- [ ] Liste des animaux : pagination par 10, avec le nombre de résultats.
- [ ] Liste des animaux : filtre par espèce, conservé dans l'adresse.
- [ ] Liste des consultations : recherche par animal, propriétaire ou motif.
- [ ] Liste des consultations : filtre par période (du / au).
- [ ] Liste des consultations : tri par date (récent / ancien) et pagination.
- [ ] Conserver recherche, tri et page dans les liens de pagination.
- [ ] **Tableau de bord** sur `/` : nombre de propriétaires, d'animaux, de consultations, et les 5 dernières consultations.
- [x] Mettre à jour `tests/Unit/AnimalControllerTest.php` (2 tests : historique trié, historique vide).
- [ ] Mettre à jour `tests/Unit/ConsultationControllerTest.php` après les ajouts de la liste.

## Phase 2 — Fiche animal complète (attend une migration de Mihantsa)

Envoyer à Mihantsa la liste des champs, puis coder :

- [ ] Champs : poids, numéro de puce, allergies, antécédents, statut (actif / décédé), photo.
- [ ] Formulaires `animals/create.twig` et `animals/edit.twig` : ajouter les champs.
- [ ] `AnimalController::store()` / `update()` : validation des nouveaux champs.
- [ ] Photo : nom de fichier en base, dossier `public/uploads/`, contrôle du type et de la taille.
- [ ] Image par défaut quand il n'y a pas de photo.
- [ ] Afficher le statut dans la liste et la fiche.
- [ ] Tests des nouveaux champs.

## Phase 3 — Module rendez-vous (module entier, fichiers neufs)

- [ ] Table `rendez_vous` (animal_id, utilisateur_id, date_heure, motif, statut).
- [ ] `app/Model/RendezVous.php`.
- [ ] `app/Controller/RendezVousController.php`.
- [ ] Vues : `app/views/rendez_vous/index.twig`, `create.twig`, `edit.twig`, `show.twig`.
- [ ] Statuts : prévu / honoré / annulé.
- [ ] Lien « Créer la consultation » depuis un rendez-vous honoré.
- [ ] Demander les routes à Mihantsa (une seule demande groupée).
- [ ] Tests : `tests/Unit/RendezVousControllerTest.php`.

---

# E. À décider ensemble (aucun code avant décision)

- [ ] Le rôle `veterinaire` reste-t-il traduit en `gestionnaire` ? (aujourd'hui oui, dans `RoleMiddleware`)
- [ ] Le stock de médicaments est-il exigé par l'enseignant ?
- [ ] Les rendez-vous sont-ils exigés ?
- [ ] Les factures sont-elles exigées ? (aucun code écrit pour l'instant)
- [ ] La photo d'un animal est-elle exigée ?
- [ ] L'inscription publique est-elle exigée, ou l'administrateur crée-t-il les comptes ?
- [ ] Qui fait le module factures ? **Une seule personne**, fichiers neufs, pas avant décision.

---

# F. Ordre de la prochaine séance

Une tâche à la fois. Tester avant de passer à la suivante.

1. **Mihantsa** : `layout.twig` + page 404 + `README.md`.
2. ✅ **Fanouellah** : historique des consultations sur la fiche animal. (fait le 11/12/2026 — `composer test` OK 83 tests, `composer analyse` OK, rendu vu dans le navigateur)
3. **Fanouellah** : confirmations avant suppression.
4. **Mihantsa** : vérification base + recréation depuis un dossier vide.
5. **Fanouellah** : recherche, filtres et pagination des consultations.
6. **Fanouellah** : tableau de bord de l'accueil.
7. **Ensemble** : décisions de la section E.
8. **Mihantsa** : migration des nouveaux champs animal.
9. **Fanouellah** : fiche animal complète.
10. **Ensemble** : choisir le module suivant (stock ou rendez-vous).

---

# G. Contrôle anti-conflit avant chaque envoi sur Git

- [ ] `git status` ne montre que **mes** fichiers.
- [ ] Aucun fichier de l'autre membre n'apparaît.
- [ ] `composer test` passe.
- [ ] `composer analyse` passe.
- [ ] Le commit a un message clair : `Ajout historique consultations sur la fiche animal`.
- [ ] `git pull` fait juste avant.

---

# H. Règle de validation d'une fonctionnalité

Une tâche est terminée seulement si :

1. Le code est écrit et testé dans le navigateur.
2. `composer test` et `composer analyse` passent.
3. Les droits d'accès sont vérifiés.
4. Les erreurs possibles sont traitées (champ vide, identifiant inexistant).
5. Les deux membres comprennent ce qui a été fait.
6. Le travail est commité sur sa propre branche.
