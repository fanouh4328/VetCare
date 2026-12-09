# Suivi d'avancement du binôme : niveau 2

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur                                                                                 |
| ------------------------------------------- | -------------------------------------------------------------------------------------- |
| Membre 1 (user git)                         | Mihantsa19                                                                            |
| ETU 1 (numéro étudiant du membre 1)         | 4252                                                                                   |
| Membre 2 (user git)                         | fanouh4328                                                                             |
| ETU 2 (numéro étudiant du membre 2)         | 4328                                                                                   |
| Contexte choisi (gargote, papeterie, autre) | Clinique Vétérinaire                                                                   |
| Nom du projet                               | VetCare                                                                                |
| Adresse du dépôt Git                        | [https://github.com/fanouh4328/VetCare.git](https://github.com/fanouh4328/VetCare.git) |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les propriétaires : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite fonctionne avec les migrations
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :**

La base de données fonctionne avec les migrations. Le chargement des données de test doit être vérifié depuis un nouveau clone du projet.

---

## Vue d'ensemble

| #  | Étape                                                   | Statut   | Date de fin |
| -- | ------------------------------------------------------- | -------- | ----------- |
| 1  | Produits et catégories (ici : propriétaires et animaux) | Terminé  | 09/12/2026  |
| 2  | Commandes et lignes de commande (ici : consultations)   | Terminé  | 09/12/2026  |
| 3  | Tri, recherche et filtres                               | Terminé  | 09/12/2026  |
| 4  | Formulaires complets                                    | Terminé  | 09/12/2026  |
| 5  | Suppression logique et suppression définitive           | À faire  | …           |
| 6  | Tableau de bord                                         | À faire  | …           |
| 7  | Profil et paramètres                                    | Terminé  | 09/12/2026  |
| 8  | Navigation et retours à l'utilisateur                   | Terminé  | 09/12/2026  |
| 9  | Design finalisé                                         | Terminé  | 09/12/2026  |
| 10 | Jalon final et démonstration                            | En cours | …           |

---

## Étape 1 : Produits et catégories

> Adaptation VetCare : les « produits et catégories » sont les **animaux et leur propriétaire**.

| Fonction                                                                           | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------------------------------------------------- | ---- | ---------- | -------------------------------------- |
| Tables `Proprietaire` et `Animal` ajoutées au schéma                               | [x]  | 09/12/2026 | les deux                               |
| Liste des propriétaires                                                            | [x]  | 09/12/2026 | ETU 1                                  |
| Recherche, tri et pagination des propriétaires                                     | [x]  | 09/12/2026 | ETU 1                                  |
| Détail d'un propriétaire                                                           | [x]  | 09/12/2026 | ETU 1                                  |
| Création et modification d'un propriétaire                                         | [x]  | 09/12/2026 | ETU 1                                  |
| Suppression d'un propriétaire avec vérification des animaux associés               | [x]  | 09/12/2026 | ETU 1                                  |
| Liste des animaux avec leur propriétaire                                           | [x]  | 09/12/2026 | ETU 2                                  |
| Détail d'un animal                                                                 | [x]  | 09/12/2026 | ETU 2                                  |
| Création et modification d'un animal (nom, espèce, race, sexe, date, propriétaire) | [x]  | 09/12/2026 | ETU 2                                  |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire                 | [x]  | 09/12/2026 | les deux                               |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Les tables principales sont `proprietaires`, `animaux` et `consultations`. Chaque animal appartient à un propriétaire grâce à `proprietaire_id`. Chaque consultation est liée à un animal grâce à `animal_id`.

Les clés étrangères protègent les relations entre les données. On ne peut pas supprimer un propriétaire qui possède encore des animaux. On ne peut pas supprimer un animal qui possède des consultations.

Les champs obligatoires sont vérifiés avant l'enregistrement. Il n'y a pas de prix ni de stock dans VetCare, car le projet concerne une clinique vétérinaire.

---

## Étape 2 : Commandes et lignes de commande

> Adaptation VetCare : la « commande » est la **consultation**, liée à un animal et au vétérinaire connecté.

| Fonction                                                                  | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux)                  |
| ------------------------------------------------------------------------- | ---- | ---------- | ------------------------------------------------------- |
| Tables `Consultation` ajoutées au schéma                                  | [x]  | 09/12/2026 | les deux                                                |
| Création d'une consultation                                               | [x]  | 09/12/2026 | ETU 2                                                   |
| Prix unitaire copié dans la ligne (`unit_price`)                          | [ ]  | Sans objet | —                                                       |
| Total de la commande recalculé à chaque modification des lignes           | [ ]  | Sans objet | —                                                       |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [ ]  | Sans objet | —                                                       |
| Liste et détail d'une consultation avec l'animal et le propriétaire       | [x]  | 09/12/2026 | ETU 2                                                   |
| Un utilisateur ne modifie que ses propres commandes                       | [ ]  | Sans objet | Les consultations sont gérées selon les rôles autorisés |
| Annulation d'une commande par le gestionnaire                             | [ ]  | Sans objet | —                                                       |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

VetCare ne gère pas de prix ni de total de commande. Une consultation contient les informations médicales de l'animal. Le `utilisateur_id` vient de la session et non du formulaire. Cela évite qu'un utilisateur choisisse lui-même un autre identifiant.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Les tests vérifient les rôles et les accès aux routes. Un utilisateur sans autorisation ne peut pas accéder aux pages protégées. Un jeton CSRF invalide provoque un refus. Les tests des consultations vérifient aussi que l'identifiant de l'utilisateur vient de la session.

---

## Étape 3 : Tri, recherche et filtres

| Fonction                                                              | Fait | Date       | Réalisé par (ETU 1, ETU 2 ou les deux) |
| --------------------------------------------------------------------- | ---- | ---------- | -------------------------------------- |
| Tri par colonne sur l'ensemble des données (côté serveur)             | [x]  | 09/12/2026 | ETU 1 et ETU 2                         |
| Recherche textuelle avec délai de déclenchement                       | [x]  | 09/12/2026 | ETU 1 et ETU 2                         |
| Filtres (statut, date, catégorie)                                     | [x]  | 09/12/2026 | ETU 1 et ETU 2                         |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x]  | 09/12/2026 | les deux                               |
| Message clair quand aucun résultat ne correspond                      | [x]  | 09/12/2026 | les deux                               |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire envoie les informations au contrôleur avec la méthode GET. Le contrôleur vérifie les valeurs reçues et prépare la requête SQL. Les résultats sont ensuite envoyés à la vue pour être affichés.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** Non renseigné.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire                           | Règles de validation                                                                                   | Message d'erreur affiché                                                                                                                                                    |
| ------------------------------------ | ------------------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Animal (ajout et modification)       | Nom obligatoire, espèce obligatoire, propriétaire existant, sexe dans une liste fixe, date valide      | « Le nom est obligatoire. », « L'espèce est obligatoire. », « Choisissez un propriétaire existant. », « Date invalide. »                                                    |
| Consultation (ajout et modification) | Animal existant, date obligatoire et valide, motif obligatoire                                         | « Choisissez un animal. », « Cet animal n'existe pas. », « La date est obligatoire. », « Le motif est obligatoire. »                                                        |
| Propriétaire                         | Nom et prénom obligatoires, email valide si rempli, téléphone valide si rempli, jeton CSRF             | Messages d'erreur affichés près des champs concernés                                                                                                                        |
| Profil                               | Nom, prénom et email valides, email unique, ancien mot de passe correct, nouveau mot de passe confirmé | « Veuillez vérifier les champs obligatoires. », « Cette adresse email est déjà utilisée. », « Ancien mot de passe incorrect. », « Les mots de passe ne correspondent pas. » |

---

## Étape 5 : Suppression logique et suppression définitive

- [ ] Champ `deleted_at` présent sur les entités concernées
- [ ] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [ ] Les listes et les recherches ignorent les lignes supprimées
- [ ] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

La suppression logique n'est pas encore développée. Pour le moment, la suppression est définitive et demande une confirmation. La base bloque la suppression d'un propriétaire qui possède encore des animaux et d'un animal qui possède des consultations. Cela protège les informations médicales.

---

## Étape 6 : Tableau de bord

| Fonction                                 | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ---------------------------------------- | ---- | ---- | -------------------------------------- |
| Consultations du jour                    | [ ]  | …    | —                                      |
| Nombre total d'animaux                   | [ ]  | …    | —                                      |
| Nombre total de propriétaires            | [ ]  | …    | —                                      |
| Choix de la période                      | [ ]  | …    | —                                      |
| Graphique d'évolution adapté à la donnée | [ ]  | …    | —                                      |
| Totaux identiques à ceux des listes      | [ ]  | …    | —                                      |

**Type de graphique choisi et justification :** À définir pendant le développement du tableau de bord.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [ ] Changement de mot de passe avec saisie de l'ancien
- [ ] Aucun champ « rôle » accepté dans une requête de profil
- [ ] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Le test `testUpdateCannotChangeUserRole` vérifie qu'un utilisateur ne peut pas changer son rôle depuis son profil. Même si une valeur `role=admin` est envoyée, le rôle enregistré ne change pas.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [ ] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :**

Les listes conservent les critères de recherche, de tri et de pagination dans l'adresse. Les pages affichent des messages lorsque certaines actions réussissent ou échouent. Les formulaires gardent les valeurs saisies lorsqu'une erreur de validation apparaît.

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : non renseignée)
- [ ] Affichage correct sur téléphone
- [ ] Parcours de gestion testé par les membres du binôme

**Remarques de la personne qui a testé et corrections apportées :**

L'application utilise un thème commun. Les pages ont des tableaux, des formulaires et des boutons adaptés à VetCare. Des corrections ont été faites pour améliorer l'affichage des tableaux et des actions.

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [x] Se connecter et se déconnecter
- [x] Créer un propriétaire et corriger une erreur dans le formulaire
- [x] Créer un animal pour ce propriétaire
- [x] Filtrer et trier les listes, puis ouvrir un détail
- [x] Tenter une action interdite avec un compte sans autorisation et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier les statistiques
- [x] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit :** `d7bc1cb` — Amelioration du module proprietaires (commit local, push à confirmer).

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
| ----- | ------------- | ----------------------- | ---------------------- | ----------------------------------- |
| 1 | Assistant IA de l'éditeur | Écrire la liste des animaux avec recherche et le formulaire d'ajout | composer test (70 tests, 149 assertions) et essai dans le navigateur | Styles scopés sous main, redirections ajustées vers le détail |
| 2 | Assistant IA de l'éditeur | Écrire le détail, la modification et la suppression des consultations | Tests unitaires et essai HTTP avec session et CSRF | utilisateur_id conservé depuis la session, pas depuis le formulaire |
| 3 | Assistant IA de l'éditeur | Recherche des animaux par nom, espèce, race et propriétaire | Tests de recherche, essai /animaux?q=chien | Jokers % et _ neutralisés, terme limité à 100 caractères |
| 4 | Assistant IA de l'éditeur | Corriger une erreur PHPStan sur la lecture de ?q= | composer analyse | Lecture via getData() pour respecter le type de la collection |
| 9 | Assistant IA de l'éditeur | Corriger un tableau de consultations qui débordait | Capture d'écran de la page | flex-wrap ajouté aux actions de ligne |
---

## Journal de séance

Une ligne par séance de travail.

| Date       | Durée | Réalisé                                                                                                         | Reste à faire                                  | Blocages                      |
| ---------- | ----- | --------------------------------------------------------------------------------------------------------------- | ---------------------------------------------- | ----------------------------- |
| 07/12/2026 | 3h    | Environnement, dépôt Git, schéma SQLite, premières pages Flight                                                 | CRUD des entités                               | Git du binôme                 |
| 08/12/2026 | 3h    | Connexion, déconnexion, middleware, rôles, CRUD des propriétaires                                               | CRUD animaux et consultations                  | Aucun                         |
| 09/12/2026 | 4h    | CRUD des animaux et consultations, profil utilisateur, validation des propriétaires, 75 tests, PHPStan niveau 8 | Tableau de bord et fonctionnalités du niveau 3 | Aucun blocage technique connu |

---

## Répartition globale du travail

| Membre           | Principales contributions                                                                                                                                                                      |
| ---------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Membre 1 (ETU 1) | Authentification, connexion, déconnexion, gestion des rôles, protection des routes, CRUD des propriétaires, recherche, tri, filtres, pagination, profil utilisateur et tests des propriétaires |
| Membre 2 (ETU 2) | CRUD des animaux et des consultations, recherche des animaux, interface des modules animaux et consultations, tests des animaux et des consultations                                           |

---

## Bilan du binôme

**Points réussis :** Les modules Propriétaires, Animaux et Consultations fonctionnent. L'authentification, les rôles et le profil utilisateur sont disponibles. Les formulaires vérifient les données avant leur enregistrement. Les tests passent : 75 tests et 156 assertions. PHPStan niveau 8 ne signale aucune erreur.

**Difficultés principales du projet :** Le travail à deux demande une bonne organisation des fichiers et des commits Git. Il faut aussi éviter de modifier les mêmes fichiers en même temps.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route associe une adresse à une action du contrôleur. Les formulaires envoient des données avec GET ou POST. Le contrôleur vérifie les données avant de les enregistrer dans la base. La vue affiche ensuite les résultats à l'utilisateur.

**Points à reprendre avec l'enseignant :** Comment organiser le tableau de bord ? Quelles données doivent être affichées en priorité ? Comment mettre en place la suppression logique pour protéger l'historique médical ?
