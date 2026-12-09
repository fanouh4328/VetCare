# VetCare

Application web de gestion destinée à une clinique vétérinaire. VetCare vise à faciliter l'organisation quotidienne de la clinique et le suivi des clients, des animaux et des consultations.

## Membres du binôme

- **RAJAONARIVELO Mihantsa** — ETU 4252
- **RAKOTOARISOA Fanouellah** — ETU 4328

## Technologies utilisées

- PHP
- FlightPHP
- Composer
- SQLite

## Prérequis

Avant d'installer le projet, les outils suivants doivent être installés :

- PHP avec les extensions PDO et SQLite activées
- Composer
- Git

## Installation du projet

### 1. Cloner le dépôt

```bash
git clone https://github.com/fanouh4328/VetCare.git
```

### 2. Accéder au dossier du projet

```bash
cd VetCare
```

### 3. Installer les dépendances PHP

```bash
composer install
```

### 4. Préparer le fichier de configuration

Créer le fichier `.env` à partir du fichier `.env.example`.

**Sous Windows (CMD) :**

```cmd
copy .env.example .env
```

**Sous Linux :**

```bash
cp .env.example .env
```

> Si le fichier `.env` existe déjà, ne pas le remplacer.

## Lancement de l'application

Depuis le dossier du projet, exécuter :

```bash
composer start
```

Puis ouvrir l'application dans le navigateur :

http://localhost:8000

Pour arrêter le serveur, revenir dans le terminal et appuyer sur `Ctrl + C`.

## Base de données

VetCare utilise SQLite pour stocker les données.
Le fichier de base de données local ne doit pas être envoyé sur Git.
Pour exécuter les migrations :

```bash
php runway migrate
```

## Développement en binôme

Avant de commencer à travailler, récupérer les dernières modifications :

```bash
git pull
```

Après avoir effectué des modifications :

1. Vérifier les fichiers modifiés :

   ```bash
   git status
   ```

2. Ajouter les fichiers à enregistrer :

   ```bash
   git add .
   ```

3. Créer un commit :

   ```bash
   git commit -m "Description des modifications"
   ```

4. Envoyer les modifications sur GitHub :

   ```bash
   git push
   ```

---

juste pour ne pas oublier , 
User : jean.veto@vetcare.test / password123
MDP : password123