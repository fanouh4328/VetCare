# VetCare

Application web de gestion destinée à une clinique vétérinaire. VetCare facilite
l'organisation quotidienne de la clinique et le suivi des clients, des animaux et
des consultations.

## Membres du binôme

- **RAJAONARIVELO Mihantsa** — ETU 4252
- **RAKOTOARISOA Fanouellah** — ETU 4328

## Technologies utilisées

- PHP
- FlightPHP
- Twig (vues)
- Composer
- SQLite

## Prérequis

- PHP avec les extensions PDO et SQLite activées
- Composer
- Git

## Installation

### 1. Cloner le dépôt

```bash
git clone https://github.com/fanouh4328/VetCare.git
cd VetCare
```

### 2. Installer les dépendances PHP

```bash
composer install
```

### 3. Préparer le fichier de configuration

Créer le fichier `.env` à partir de `.env.example`.

**Sous Windows (CMD) :**

```cmd
copy .env.example .env
```

**Sous Linux :**

```bash
cp .env.example .env
```

> Si le fichier `.env` existe déjà, ne pas le remplacer.

## Création de la base de données

VetCare utilise SQLite. Le fichier `database.sqlite` reste local et ne doit pas
être envoyé sur Git.

### 1. Créer les tables (migrations)

```bash
php runway migrate
```

### 2. Importer les données de test

```bash
sqlite3 database.sqlite < database/seed.sql
```

Autre fichier de données de test possible : `database/donnees_test.sql`.

### 3. Tout recréer depuis zéro

Supprimer le fichier, puis relancer les deux commandes ci-dessus :

```bash
rm database.sqlite          # Linux
php runway migrate
sqlite3 database.sqlite < database/seed.sql
```

Sous Windows (CMD) : `del database.sqlite`.

> `database.sqlite` ne se versionne pas : chaque membre recrée sa base en local.
> `database/seed.sql` reste la source des données de test : ne pas modifier la base
> à la main sans mettre le seed à jour.

### 4. Autre méthode : importer le schéma complet

`database/schema.sql` contient la même structure que les migrations, et inscrit
les migrations déjà appliquées dans `_migrations`. Il remplace l'étape
`php runway migrate` :

```bash
rm database.sqlite
sqlite3 database.sqlite < database/schema.sql
sqlite3 database.sqlite < database/seed.sql
```

Structure de référence : `database/schema.sql`.

> La table `posts` (exemple du squelette FlightPHP) est **conservée** : les routes
> `/posts` et `/api/posts` du squelette l'utilisent encore. Elle ne sert pas à
> VetCare et pourra être retirée quand ces routes seront supprimées.

## Lancement de l'application

```bash
composer start
```

Ouvrir ensuite : http://localhost:8000

Pour arrêter le serveur, revenir dans le terminal et appuyer sur `Ctrl + C`.

## Comptes de test

Page de connexion : http://localhost:8000/login

| Rôle | Email | Mot de passe |
|---|---|---|
| Vétérinaire | `jean.veto@vetcare.test` | `password123` |
| Secrétaire | `secretaire@vetcare.test` | `password123` |
| Administrateur | `marie.admin@vetcare.test` | `password123` |

## Vérifications

```bash
composer test     # PHPUnit
composer analyse  # PHPStan
composer check    # les deux
```

## Organisation des dossiers

| Dossier | Contenu |
|---|---|
| `app/Controller/` | contrôleurs |
| `app/Model/` | modèles (Active Record) |
| `app/views/` | vues Twig |
| `app/config/` | configuration et routes |
| `migrations/` | migrations SQL |
| `database/` | schéma et données de test |
| `tests/Unit/` | tests unitaires |

## Développement en binôme

Avant de commencer une séance :

```bash
git pull
```

Chacun travaille sur sa branche : `4252-mihantsa` ou `4328-fanouellah`.

Après une modification :

1. Vérifier les fichiers modifiés :

   ```bash
   git status
   ```

2. Ajouter **seulement ses propres fichiers** (jamais `git add .`) :

   ```bash
   git add app/views/animals/
   ```

3. Créer un commit clair :

   ```bash
   git commit -m "Ajout de l'historique des consultations"
   ```

4. Envoyer la branche :

   ```bash
   git push
   ```

Merger sur `main` seulement quand `composer test` passe.
