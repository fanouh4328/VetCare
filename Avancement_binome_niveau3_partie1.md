# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | mihantsa19 |
| ETU 1 (numéro étudiant du membre 1) | 4252 |
| Membre 2 (user git) | fanouh4328 |
| ETU 2 (numéro étudiant du membre 2) | 4328 |
| Contexte choisi (gargote, papeterie, autre) | Clinique Vétérinaire |
| Nom du projet | VetCare |
| Adresse du dépôt Git | https://github.com/fanouh4328/VetCare.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

VetCare n'a pas de produits ni de commandes : l'équivalent est « propriétaires, animaux et consultations ». Les cases sont adaptées à ce contexte.

- [x] Propriétaires, animaux et consultations fonctionnent (création, liste, détail, modification, suppression). Sans objet pour le « total recalculé » : VetCare n'a pas de prix ni de commandes.
- [x] Recherche côté serveur : la liste des animaux cherche par nom, espèce, race ou propriétaire, et le mot cherché reste dans l'adresse. Les consultations ont maintenant une recherche, un filtre par période, un tri et une pagination (fait le 11/12/2026).
- [ ] La suppression logique (`deleted_at`) fonctionne — pas encore faite : le schéma ne contient pas de colonne `deleted_at` et la suppression est définitive.
- [ ] Le tableau de bord, le profil et les retours à l'utilisateur sont en place — le profil et le tableau de bord sont faits. Le fil d'Ariane est sur toutes les listes et toutes les fiches, y compris la fiche d'une consultation. Une confirmation s'affiche avant chaque suppression. Il manque encore un message de succès après une action (seules les erreurs s'affichent).
- [ ] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour — le `README` décrit l'installation, mais pas les comptes de démonstration ni l'envoi des e-mails ; `seed.sql` contient deux comptes dont l'empreinte ne correspond pas à `password123`.

**Points du niveau 2 encore fragiles à corriger avant de continuer :** les empreintes de `database/seed.sql` et `database/donnees_test.sql` ne correspondent pas au mot de passe annoncé (`password123`), donc la connexion de démonstration échoue avec ces scripts ; la suppression logique `deleted_at` n'existe pas ; il n'y a pas de message de succès ; le menu partagé (`app/views/layout.twig`) affiche encore « FlightPHP » et n'a pas de lien vers Animaux et Consultations.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | À faire | … |
| 2 | Vérification de l'adresse e-mail | À faire | … |
| 3 | Journal des actions sensibles | À faire | … |
| 4 | Historique des changements de statut des commandes | À faire | … |
| 5 | Tests de sécurité de la partie 1 | À faire | … |
| 6 | Jalon de la partie 1 | À faire | … |

---

## Étape 1 : Mot de passe oublié

Aucune ligne de cette étape n'existe dans le code. Vérification faite en cherchant `reset`, `token` et `password_reset` dans le dépôt : les seuls jetons trouvés sont les jetons CSRF des formulaires.

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [ ] | … | … |
| Jeton aléatoire stocké avec une date d'expiration | [ ] | … | … |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [ ] | … | … |
| Page de saisie du nouveau mot de passe | [ ] | … | … |
| Jeton à usage unique, invalidé après emploi | [ ] | … | … |
| Message identique que le compte existe ou non | [ ] | … | … |
| Limite du nombre de demandes par adresse ou par période | [ ] | … | … |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : pas encore décidé (étape non commencée).
- Jeton stocké en clair ou haché, avec la raison : pas encore décidé (étape non commencée).
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : pas encore décidé. VetCare n'a aucune configuration d'envoi d'e-mail pour le moment.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Un lien de réinitialisation traîne parfois dans une boîte e-mail pendant des semaines. S'il n'expire pas, une personne qui lit cette boîte plus tard peut encore prendre le compte. Il doit aussi ne servir qu'une fois, sinon le même lien reste utilisable pour changer le mot de passe plusieurs fois.

---

## Étape 2 : Vérification de l'adresse e-mail

Aucun champ de suivi n'existe : la table `utilisateurs` contient seulement `nom`, `prenom`, `email`, `mot_de_passe`, `role` et `date_creation`. Il n'y a pas d'inscription dans l'application (les comptes viennent du `seed.sql`), donc aucun lien de vérification n'est envoyé.

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [ ] | … | … |
| Lien de vérification envoyé à l'inscription | [ ] | … | … |
| Renvoi possible du lien | [ ] | … | … |
| Accès limité tant que l'adresse n'est pas vérifiée | [ ] | … | … |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | … | … |
| Ancienne adresse conservée jusqu'à la confirmation | [ ] | … | … |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Pas encore décidée (étape non commencée). Le profil permet déjà de changer le nom, le prénom et l'e-mail sans aucune vérification : c'est le point à traiter en premier pour cette étape.

---

## Étape 3 : Journal des actions sensibles

Il n'y a pas de table de journal et aucun écran `/admin/journal`. Vérification faite en cherchant `AuditLog`, `audit_log` et `journal` dans le dépôt : aucun résultat dans le code.

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [ ] | … | … |
| Connexions échouées enregistrées | [ ] | … | … |
| Suppressions (logiques et définitives) enregistrées | [ ] | … | … |
| Changements de rôle enregistrés | [ ] | … | … |
| Écran `/admin/journal` réservé à l'administrateur | [ ] | … | … |
| Liste paginée avec filtre par action, utilisateur et date | [ ] | … | … |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [ ] | … | … |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Aucune action journalisée pour le moment | Le journal n'existe pas encore. |
| Connexion échouée (prévue) | Voir les tentatives répétées sur un compte. |
| Suppression d'un propriétaire, d'un animal ou d'une consultation (prévue) | Savoir qui a effacé une donnée et quand, car ces suppressions sont définitives. |
| Changement de rôle (prévu) | Un rôle donne des droits : il faut garder la trace de qui l'a donné. |

---

## Étape 4 : Historique des changements de statut des commandes

VetCare n'a ni commandes ni statuts : les tables sont `utilisateurs`, `proprietaires`, `animaux` et `consultations`. Cette étape est donc sans objet en l'état ; l'équivalent possible serait un historique du statut d'une consultation (par exemple « planifiée », « terminée », « annulée »), qui n'existe pas non plus.

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ] | … | … |
| Enregistrement automatique à chaque changement de statut | [ ] | … | … |
| Affichage chronologique dans le détail d'une commande | [ ] | … | … |
| Transitions de statut autorisées définies et contrôlées côté serveur | [ ] | … | … |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| Sans objet (pas de commande dans VetCare) | … | … |

---

## Étape 5 : Tests de sécurité de la partie 1

Les six tests demandés portent sur des fonctions qui n'existent pas encore : ils ne peuvent donc pas être écrits.

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Non testable : pas de jeton de réinitialisation |
| Jeton de réinitialisation déjà utilisé | Refusé | Non testable : pas de jeton de réinitialisation |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Non testable : pas de page de demande |
| Plusieurs demandes rapprochées | Limite appliquée | Non testable : pas de page de demande |
| Accès au journal avec un compte non administrateur | Refus (403) | Non testable : pas d'écran journal |
| Changement de statut non autorisé par un utilisateur | Refus | Non testable : pas de statut |

**Autres tests réalisés :** `composer test` passe avec 91 tests et 178 assertions (PHPUnit 9.6) et `composer analyse` (PHPStan niveau 8) ne trouve aucune erreur. Les tests ajoutés le 11/12/2026 vérifient la fiche animal (historique trié, historique vide), la liste des animaux (filtre par espèce, pagination par 10), la liste des consultations (recherche, tri récent / ancien, filtre par période, période invalide ignorée, pagination) et le tableau de bord (compteurs et 5 dernières consultations). Ils couvrent les contrôleurs Propriétaire, Animal, Consultation et Profil, les en-têtes de sécurité, la configuration, les commandes de migration, le refus d'un jeton CSRF invalide et le refus d'accès aux routes réservées au gestionnaire par un rôle non autorisé (`RoleMiddlewareTest`, `RoleAccessMiddlewareTest`).

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit :** bc61427e400a0944b087d2bf78111efa59177f05 (10/12/2026). Les fichiers du 11/12/2026 (historique des consultations, filtres, pagination, confirmations, tableau de bord) ne sont pas encore commités.

---

## Usage de l'IA

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Niveau 1–2 (CRUD) | Assistant de code | Aider à écrire les contrôleurs et les vues des propriétaires, des animaux et des consultations | `composer test` et `composer analyse` ; essai dans le navigateur sur chaque écran | Messages de validation réécrits en français simple ; jetons CSRF ajoutés aux formulaires que l'IA avait laissés sans jeton |
| Niveau 2 (suivi) | Assistant de code | Aider à remplir le fichier d'avancement du niveau 2 | Relecture du code de chaque case avant de la cocher | Lignes « prix, total, statut, annulation » marquées « sans objet » car VetCare n'a pas de commandes |
| Niveau 3 (partie 1) | Assistant de code | Savoir quelles fonctions de la partie 1 existent déjà dans le dépôt | Recherche de `reset`, `token`, `email_verified`, `AuditLog` dans tout le dépôt | Toutes les cases laissées décochées : le code ne contient encore aucune de ces fonctions |
| Niveau 3 (partie 1) | Assistant de code | Proposer un découpage du travail entre les deux membres | Discussion entre les deux membres | Découpage réécrit pour suivre les fichiers déjà tenus par chacun |
| Niveau 2 (complément, 11/12/2026) | Assistant de code | Écrire l'historique des consultations sur la fiche animal, avec les tests | `composer check` puis essai dans le navigateur sur la fiche de Milo (1 consultation) et celle de Coco (aucune) | Requête placée dans une méthode privée du contrôleur et non dans la vue ; erreur PHPStan sur `$animal->id` corrigée ; tests relus et ajoutés après coup |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

L'IA a proposé de cocher les cases des étapes 1 à 3 (« mot de passe oublié », « vérification e-mail », « journal ») parce que ces fonctions sont habituelles dans une application web. Nous l'avons repéré en cherchant les mots `reset`, `token`, `email_verified_at` et `AuditLog` dans le dépôt : aucune de ces fonctions n'est écrite. Un fichier de suivi doit décrire notre code, pas un code habituel. Les cases sont restées décochées.

---

## Journal de séance

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | … | Mise en place du projet FlightPHP, connexion et déconnexion avec mot de passe haché, rôles et routes protégées, début des propriétaires | CRUD animaux et consultations | Aucun |
| 08/12/2026 | … | CRUD propriétaires, animaux et consultations ; tri, recherche et filtres côté serveur ; page de profil | Tableau de bord, messages de succès, `deleted_at` | Aucun |
| 09/12/2026 | … | Jeu de tests PHPUnit (70 tests), relecture du niveau 2, début de la lecture du niveau 3 | Toute la partie 1 : mot de passe oublié, vérification e-mail, journal | Le `seed.sql` ne donne pas le mot de passe annoncé |
| 10/12/2026 | … | Lecture du code, essai complet de l'application (connexion, pages protégées, jeton CSRF, formulaire invalide, page inconnue), répartition des tâches dans `To do Final.md` | Corriger le menu, créer la page 404, ajouter le tableau de bord | Aucun |
| 11/12/2026 | … | Historique des consultations sur la fiche animal (contrôleur, vue, 2 tests), fil d'Ariane de la fiche animal, rendu vérifié dans le navigateur, mise à jour des deux fichiers de suivi | Confirmation avant suppression, recherche et filtres des consultations, tableau de bord | Aucun |
| 11/12/2026 (2) | … | Phase 1 terminée : confirmation avant suppression, filtre par espèce et pagination des animaux, recherche / période / tri / pagination des consultations, fil d'Ariane de la fiche consultation, tableau de bord de l'accueil, 8 tests. `composer check` OK (91 tests) et 7 pages ouvertes dans le navigateur | Phases 2 et 3 : elles attendent la migration des champs animal et les routes de Mihantsa | Aucun |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Niveau 2 : propriétaires, base de données, scripts SQL. Partie 1 : rien de commencé. Proposition à valider : table des jetons et mot de passe oublié. |
| Membre 2 (ETU 2) | Niveau 2 : animaux, consultations, interface, profil. Complément du 11/12/2026 : historique des consultations sur la fiche animal, fil d'Ariane de cette fiche, 2 tests. Puis phase 1 de la prochaine séance : confirmations avant suppression, recherche, filtres, tri et pagination des listes, tableau de bord, 8 tests de plus. Partie 1 : rien de commencé. Proposition à valider : vérification de l'e-mail, journal des actions et écran `/admin/journal`. |

---

## Bilan de la partie 1

**Points réussis :** le niveau 2 tient debout : les trois CRUD fonctionnent, la recherche, le tri et les filtres sont faits côté serveur, les formulaires portent un jeton CSRF, les routes sont protégées par le rôle, et 91 tests passent.

**Difficultés principales :** le temps. La partie 1 n'est pas commencée et demande trois fonctions complètes, dont une vérification d'e-mail qui oblige à choisir une méthode d'envoi. Le `seed.sql` avec une empreinte de mot de passe fausse nous a aussi fait perdre du temps au démarrage.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** protéger une page ne suffit pas : il faut aussi vérifier chaque donnée reçue. Un utilisateur connecté peut envoyer n'importe quel formulaire, donc le serveur contrôle le jeton CSRF et le rôle à chaque envoi, et pas seulement à l'affichage de la page.

**Points à reprendre avec l'enseignant :** le choix de la durée de vie d'un jeton de réinitialisation ; comment traiter l'étape 4 quand le projet n'a pas de commandes ; la méthode d'envoi d'e-mail attendue pour la démonstration.
