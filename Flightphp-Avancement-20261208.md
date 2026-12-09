# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Mihantsa20 |
| ETU 1 (numéro étudiant du membre 1) | 4252 |
| Membre 2 (user git) | fanouh4328 |
| ETU 2 (numéro étudiant du membre 2) | 4328 |
| Contexte choisi (gargote, papeterie, autre) | Clinique Vétérinaire |
| Nom du projet | VetCare |
| Adresse du dépôt Git | https://github.com/fanouh4328/VetCare.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [ ] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [ ] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** L'inscription n'existe pas encore (seuls des comptes de démonstration sont créés par le script). La base se crée avec `php runway migrate`, mais le chargement de `database/seed.sql` n'est pas encore une commande documentée ni testée depuis un nouveau clone. Les mots de passe hachés de `database/donnees_test.sql` ne correspondent pas au mot de passe annoncé dans le README.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories (ici : propriétaires et animaux) | Terminé | 09/12/2026 |
| 2 | Commandes et lignes de commande (ici : consultations) | Terminé | 09/12/2026 |
| 3 | Tri, recherche et filtres | En cours | … |
| 4 | Formulaires complets | En cours | … |
| 5 | Suppression logique et suppression définitive | À faire | … |
| 6 | Tableau de bord | À faire | … |
| 7 | Profil et paramètres | Terminé | 09/12/2026 |
| 8 | Navigation et retours à l'utilisateur | En cours | … |
| 9 | Design finalisé | En cours | … |
| 10 | Jalon final et démonstration | En cours | … |

---

## Étape 1 : Produits et catégories

> Adaptation VetCare : les « produits et catégories » sont les **animaux et leur propriétaire**.

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Proprietaire` et `Animal` ajoutées au schéma | [x] | 09/12/2026 | les deux |
| Liste des animaux avec leur propriétaire | [x] | 09/12/2026 | ETU 2 |
| Détail d'un animal | [x] | 09/12/2026 | ETU 2 |
| Création et modification d'un animal (nom, espèce, race, sexe, date, propriétaire) | [x] | 09/12/2026 | ETU 2 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 09/12/2026 | les deux |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Les tables sont `proprietaires`, `animaux` et `consultations`. `animaux.proprietaire_id` est une clé étrangère NOT NULL vers `proprietaires(id)`, et `consultations.animal_id` une clé étrangère NOT NULL vers `animaux(id)`. Les suppressions liées utilisent `ON DELETE RESTRICT` : on ne peut pas supprimer un propriétaire qui a des animaux, ni un animal qui a des consultations. `nom` et `espece` sont obligatoires. Les index `idx_animaux_proprietaire` et `idx_consultations_animal` accélèrent les jointures des listes. Il n'y a pas de prix ni de stock : le projet ne vend pas de produits.

---

## Étape 2 : Commandes et lignes de commande

> Adaptation VetCare : la « commande » est la **consultation**, liée à un animal et au vétérinaire connecté.

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Consultation` ajoutée au schéma | [x] | 09/12/2026 | les deux |
| Création d'une consultation avec plusieurs lignes | [x] | 09/12/2026 | ETU 2 (une consultation = un animal, un motif, un diagnostic, un traitement) |
| Prix unitaire copié dans la ligne (`unit_price`) | [ ] | Sans objet | — |
| Total de la commande recalculé à chaque modification des lignes | [ ] | Sans objet | — |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [ ] | Sans objet | — |
| Liste et détail d'une consultation avec l'animal et le propriétaire | [x] | 09/12/2026 | ETU 2 |
| Un utilisateur ne modifie que ses propres commandes | [ ] | Sans objet | Toute consultation est gérée par un gestionnaire ou un administrateur |
| Annulation d'une commande par le gestionnaire | [ ] | Sans objet | — |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

VetCare n'a pas de total ni de prix unitaire. À la place, la consultation garde une trace : `animal_id` vient du formulaire, mais `utilisateur_id` vient toujours de la session et jamais du formulaire. Une modification garde le `utilisateur_id` d'origine. Ainsi, un utilisateur ne peut pas s'attribuer une consultation à la place d'un autre.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Les tests `roleAccessMiddlewareTest` montrent qu'un vétérinaire est accepté sur les routes gestionnaire et qu'un rôle non autorisé est refusé. En HTTP réel, une page protégée sans session redirige vers `/login`, et un jeton CSRF invalide renvoie 403. Un identifiant inexistant (`/animaux/999`, `/consultations/999`) renvoie 404. Les tests `ConsultationControllerTest` vérifient aussi que `utilisateur_id` est pris dans la session.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 09/12/2026 | ETU 1 (propriétaires) |
| Recherche textuelle avec délai de déclenchement | [ ] | … | — |
| Filtres (statut, date, catégorie) | [x] | 09/12/2026 | ETU 1 (téléphone, email) |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 09/12/2026 | les deux |
| Message clair quand aucun résultat ne correspond | [x] | 09/12/2026 | les deux |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire envoie ses champs en GET (`recherche`, `tri`, `filtre`, `q`, `page`), donc ils restent dans l'adresse. Le contrôleur lit la requête, vérifie chaque valeur contre une liste blanche, puis construit une requête préparée. Les valeurs recherchées passent en paramètres `?`, et les caractères `%` et `_` sont neutralisés par `ESCAPE '\'` sur la recherche des animaux.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** …

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [ ] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Animal (ajout et modification) | Nom obligatoire, espèce obligatoire, propriétaire existant, sexe dans une liste fixe, date au format AAAA-MM-JJ | « Le nom est obligatoire. », « L'espèce est obligatoire. », « Choisissez un propriétaire existant. », « Le sexe doit être Mâle, Femelle ou Inconnu. », « Date invalide (format attendu : AAAA-MM-JJ). » |
| Consultation (ajout et modification) | Animal existant, date obligatoire et valide, motif obligatoire | « Choisissez un animal. », « Cet animal n'existe pas. », « La date de la consultation est obligatoire. », « Date invalide. », « Le motif est obligatoire. » |
| Propriétaire | Champs obligatoires, email valide quand il est rempli, jeton CSRF | Messages du contrôleur des propriétaires |
| Profil | Nom, prénom et email valides, email unique, ancien mot de passe correct, nouveau mot de passe de 8 caractères minimum et confirmé | « Veuillez vérifier les champs obligatoires. », « Cette adresse email est déjà utilisée. », « Ancien mot de passe incorrect. », « Le nouveau mot de passe doit contenir au moins 8 caractères. », « Les mots de passe ne correspondent pas. » |

---

## Étape 5 : Suppression logique et suppression définitive

- [ ] Champ `deleted_at` présent sur les entités concernées
- [ ] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [ ] Les listes et les recherches ignorent les lignes supprimées
- [ ] Suppression définitive réservée à l'administrateur
- [ ] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Pas encore de suppression logique. La suppression actuelle est définitive et protégée par une confirmation. Les données liées sont bloquées par `ON DELETE RESTRICT` : un animal qui a des consultations ne peut pas être supprimé, et le message de refus s'affiche. Un propriétaire qui a des animaux ne peut pas être supprimé non plus. Ce choix évite de perdre l'historique médical.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [ ] | … | — |
| Chiffre d'affaires | [ ] | … | — |
| Commandes en attente | [ ] | … | — |
| Choix de la période | [ ] | … | — |
| Graphique d'évolution adapté à la donnée | [ ] | … | — |
| Totaux identiques à ceux des listes | [ ] | … | — |

**Type de graphique choisi et justification :** …

**Requête SQL principale du tableau de bord (à coller) :**

```sql
…
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Le test `testUpdateCannotChangeUserRole` envoie `role=admin` dans la requête de profil. Après l'enregistrement, le rôle en base ne change pas, et la session reprend le rôle lu en base. Le contrôleur ne lit jamais le champ `role` du formulaire.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [ ] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Les listes gardent leurs critères dans l'adresse (`/animaux?q=chien`, `/proprietaires?recherche=…&tri=…&filtre=…&page=…`), mais les tests avec le bouton « retour » et le rafraîchissement ne sont pas encore faits. Il manque aussi les messages de succès après une action : seules les erreurs sont affichées.

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [ ] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [ ] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Un thème sombre commun existe dans `layout.twig`, et les pages VetCare ajoutent des styles scopés sous `main`. La charte n'est pas encore écrite : le logo affiche encore « FlightPHP », le menu ne contient pas les liens Animaux et Consultations, et le contraste n'a pas été mesuré.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [x] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [x] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [x] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Assistant IA de l'éditeur | Écrire la liste des animaux avec recherche et le formulaire d'ajout | `composer test` (70 tests, 149 assertions) et essai dans le navigateur | Styles scopés sous `main`, redirections ajustées vers le détail |
| 2 | Assistant IA de l'éditeur | Écrire le détail, la modification et la suppression des consultations | Tests unitaires et essai HTTP avec session et CSRF | `utilisateur_id` conservé depuis la session, pas depuis le formulaire |
| 3 | Assistant IA de l'éditeur | Recherche des animaux par nom, espèce, race et propriétaire | Tests de recherche, essai `/animaux?q=chien` | Jokers `%` et `_` neutralisés, terme limité à 100 caractères |
| 4 | Assistant IA de l'éditeur | Corriger une erreur PHPStan sur la lecture de `?q=` | `composer analyse` | Lecture via `getData()` pour respecter le type de la collection |
| 9 | Assistant IA de l'éditeur | Corriger un tableau de consultations qui débordait | Capture d'écran de la page | `flex-wrap` ajouté aux actions de ligne |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Un premier essai de styles globaux a repeint le bouton « Déconnexion » du menu partagé. Le problème s'est vu sur une capture de la page. La correction a été de limiter tous les styles VetCare sous `main`, pour ne pas toucher au menu commun.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

La différence entre une protection de route et une protection de donnée. Le middleware empêche d'ouvrir une page sans le bon rôle, mais le contrôleur doit quand même vérifier que la donnée demandée existe et que l'identifiant de l'utilisateur vient de la session. Sinon, un formulaire modifié pourrait changer le propriétaire d'une consultation.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | 3h | Environnement, dépôt Git, schéma SQLite, premières pages Flight | CRUD des entités | Git du binôme |
| 08/12/2026 | 3h | Connexion, déconnexion, middleware, rôles, CRUD des propriétaires | CRUD animaux et consultations | Aucun |
| 09/12/2026 | 4h | CRUD des animaux et recherche, CRUD des consultations, 70 tests, PHPStan niveau 8 | Formulaires complets, navigation, design | Hash des mots de passe du fichier de test |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Connexion et rôles, CRUD des propriétaires (liste, pagination, recherche, tri, filtres), base de données et scripts, tests des propriétaires |
| Membre 2 (ETU 2) | CRUD des animaux et des consultations, recherche des animaux, interface VetCare, tests des animaux et des consultations, vérification en HTTP réel |

---

## Bilan du binôme

**Points réussis :** Les deux CRUD principaux fonctionnent, avec validation côté serveur, jetons CSRF et droits par rôle. La recherche des animaux et des propriétaires fonctionne. 70 tests passent.

**Difficultés principales du projet :** Le fichier de données de test contient des mots de passe hachés qui ne correspondent pas au mot de passe annoncé. Les pages ne sont pas encore homogènes : certaines utilisent les styles VetCare, d'autres le style de base. Le menu commun n'a pas encore les liens métier.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route associe une adresse et une méthode HTTP à une méthode de contrôleur. Les données d'un formulaire GET restent dans l'adresse, celles d'un formulaire POST arrivent dans le corps de la requête. Le contrôleur valide ces données, puis les donne au modèle ou à une requête préparée, et la vue reçoit seulement les valeurs prêtes à afficher.

**Points à reprendre avec l'enseignant :** Faut-il une inscription publique ? Faut-il une suppression logique (`deleted_at`) pour les animaux et les consultations ? Comment adapter les rubriques « produits » et « commandes » du suivi au contexte d'une clinique vétérinaire ?
