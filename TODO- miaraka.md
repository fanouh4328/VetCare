# TODO. 4328 sy 4252


# 0. Informations du projet

| Élément | Valeur |
|---|---|
| Projet | VetCare |
| Contexte | Gestion d'une clinique vétérinaire |
| Membre 1 | Mihantsa — ETU 4252 |
| Membre 2 | Fanouellah — ETU 4328 |
| Dépôt Git | https://github.com/fanouh4328/VetCare.git |
| Technologies identifiées | PHP, FlightPHP, SQLite, Composer, Twig |

## 0.1 Règles de suivi

- [ ] Une tâche est attribuée à un membre ou aux deux.
- [ ] Une tâche n'est cochée qu'après un test réussi.
- [ ] Une fonctionnalité terminée est enregistrée dans Git avec un commit clair.
- [ ] Les deux membres savent expliquer les fonctionnalités importantes.
- [ ] Le TODO est mis à jour à chaque séance.

## 0.2 Organisation Git

- [x] Décider si le binôme travaille sur `main` uniquement ou avec des branches de fonctionnalités.
- [ ] Définir une règle simple pour nommer les branches, si elles sont utilisées.
- [ ] Définir une règle commune pour les messages de commit.
- [ ] Vérifier que les deux membres peuvent récupérer le projet.
- [ ] Vérifier que les deux membres peuvent envoyer leurs modifications.
- [ ] Éviter de modifier simultanément le même fichier sans se coordonner.

---

# 1. Vérifier et comprendre le projet existant

## 1.1 Installation et lancement

- [x] Dépôt Git du projet créé et utilisé.
- [x] FlightPHP installé.
- [x] Composer utilisé pour les dépendances.
- [x] PHP disponible dans l'environnement de développement.
- [x] SQLite utilisé comme base de données.
- [ ] Vérifier les versions de PHP et Composer sur les deux ordinateurs.
- [ ] Vérifier que l'extension `pdo_sqlite` est activée sur les deux ordinateurs.
- [ ] Vérifier qu'un nouveau clone peut installer les dépendances avec `composer install`.
- [ ] Vérifier que le serveur de développement démarre sans erreur.
- [ ] Vérifier que la page d'accueil répond dans le navigateur.
- [ ] Écrire les commandes d'installation et de lancement dans `README.md`.

## 1.2 Comprendre l'organisation

- [ ] Identifier le rôle de `app/config`.
- [ ] Identifier le rôle de `app/Controller`.
- [ ] Identifier le rôle de `app/Model`.
- [ ] Identifier le rôle de `app/Middleware`.
- [ ] Identifier le rôle de `app/views`.
- [ ] Identifier le rôle de `migrations`.
- [ ] Identifier le rôle du dossier `database`.
- [ ] Comprendre pourquoi `vendor/` n'est pas envoyé dans Git.
- [ ] Les deux membres savent expliquer le trajet d'une requête : navigateur → route → contrôleur → modèle/base de données → vue/réponse.

---

# 2. Définir les règles métier avant de développer

> Cette étape évite de coder des fonctionnalités qui ne correspondent pas aux attentes de l'enseignant.

## 2.1 Confirmer les rôles

Les documents de suivi indiquent `Visiteur`, `Utilisateur`, `Gestionnaire` et `Administrateur`. Les données de test actuelles contiennent notamment `veterinaire` et `admin`.

- [ ] Relire le cahier des charges et confirmer les rôles obligatoires.
- [ ] Demander à l'enseignant si `veterinaire` doit être un rôle distinct ou correspondre à `Utilisateur`/`Gestionnaire`.
- [ ] Écrire la liste définitive des rôles.
- [ ] Définir les pages accessibles à chaque rôle.
- [ ] Définir les actions autorisées à chaque rôle.
- [ ] Mettre à jour les données de test pour utiliser les rôles définitifs.

## 2.2 Confirmer les fonctionnalités métier

- [ ] Confirmer les entités obligatoires dans le cahier des charges.
- [ ] Confirmer si les rendez-vous sont demandés.
- [ ] Confirmer si les produits et services sont demandés.
- [ ] Confirmer si les commandes et factures sont demandées.
- [ ] Confirmer si la gestion du stock est demandée.
- [ ] Confirmer si une photo de chaque animal est demandée.
- [ ] Confirmer les fonctionnalités obligatoires pour le jalon actuel.
- [ ] Noter les fonctionnalités supplémentaires comme « optionnelles » si elles ne sont pas exigées.

---

# 3. Base de données

## 3.1 État actuel à vérifier

- [x] Une migration de création des tables VetCare existe.
- [x] La base SQLite a été créée.
- [x] La table `utilisateurs` existe.
- [x] La table `proprietaires` existe.
- [x] La table `animaux` existe.
- [x] La table `consultations` existe.
- [x] Le fichier `database/donnees_test.sql` existe.
- [x] Des données de démonstration de propriétaires ont été ajoutées.
- [ ] Vérifier la structure exacte de chaque table.
- [ ] Vérifier les types, champs obligatoires et contraintes.
- [ ] Vérifier les clés primaires et les clés étrangères.
- [ ] Vérifier que les relations empêchent les données incohérentes.
- [ ] Décider si la table `posts` du squelette FlightPHP doit être conservée ou retirée.

## 3.2 Relations attendues à vérifier

- [ ] Un propriétaire peut être lié à plusieurs animaux.
- [ ] Chaque animal est lié à un propriétaire.
- [ ] Un animal peut avoir plusieurs consultations.
- [ ] Chaque consultation concerne un animal.
- [ ] Une consultation est associée à l'utilisateur qui l'a enregistrée, si cette règle est retenue.
- [ ] Les règles de suppression des données liées sont définies et documentées.

## 3.3 Recréation de la base

- [ ] Vérifier que les migrations peuvent être exécutées sur une base vide.
- [ ] Vérifier que les données de démonstration peuvent être ajoutées après les migrations.
- [ ] Corriger les mots de passe hachés dans `database/donnees_test.sql` afin qu'ils correspondent aux comptes de test annoncés.
- [ ] Vérifier que les comptes de démonstration fonctionnent après une recréation complète de la base.
- [ ] Documenter les commandes pour créer/réinitialiser la base.
- [ ] Tester la procédure depuis un nouveau clone du dépôt.

---

# 4. Authentification

## 4.1 Connexion

- [x] `AuthController` existe.
- [x] La vue `app/views/auth/login.twig` existe.
- [x] La route GET `/login` existe.
- [x] La route POST `/login` existe.
- [x] L'utilisateur est recherché par email avec une requête préparée.
- [x] Le mot de passe est vérifié avec `password_verify()`.
- [x] La session est régénérée après une connexion réussie.
- [x] Les informations utiles de l'utilisateur sont enregistrées en session.
- [x] L'accès à une page protégée sans connexion redirige vers `/login`.
- [x] Le formulaire de connexion contient un jeton CSRF.
- [ ] Afficher un message clair si l'email ou le mot de passe est incorrect.
- [ ] Tester un email inexistant.
- [ ] Tester un mauvais mot de passe.
- [ ] Vérifier que les messages d'erreur ne révèlent pas d'information sensible.

## 4.2 Déconnexion

- [ ] Créer une route POST `/logout`.
- [ ] Ajouter la méthode de déconnexion dans `AuthController`.
- [ ] Vérifier le jeton CSRF avant de déconnecter.
- [ ] Effacer les informations de l'utilisateur dans la session.
- [ ] Ajouter un bouton « Se déconnecter » dans la navigation.
- [ ] Tester la déconnexion.
- [ ] Vérifier qu'une page protégée redirige vers `/login` après la déconnexion.

## 4.3 Inscription et gestion des comptes — À confirmer

- [ ] Vérifier dans le cahier des charges si l'inscription publique est exigée.
- [ ] Si elle est exigée, créer le formulaire et les routes d'inscription.
- [ ] Valider les champs obligatoires côté serveur.
- [ ] Vérifier le format de l'email.
- [ ] Empêcher les adresses email en double.
- [ ] Hacher chaque nouveau mot de passe avec `password_hash()`.
- [ ] Définir qui peut créer un compte.
- [ ] Vérifier si l'administrateur doit pouvoir lister les utilisateurs.
- [ ] Vérifier si l'administrateur doit pouvoir modifier ou désactiver un compte.

---

# 5. Autorisations et rôles

- [ ] Définir une matrice des droits à partir des rôles confirmés.
- [x] Un middleware `AuthMiddleware` existe.
- [x] Les routes principales sont regroupées derrière la protection de connexion.
- [ ] Créer un contrôle spécifique pour les rôles, si plusieurs niveaux d'accès sont requis.
- [ ] Protéger chaque route selon le rôle autorisé.
- [ ] Vérifier les droits dans le contrôleur côté serveur.
- [ ] Ne pas considérer le simple masquage d'un bouton comme une protection.
- [ ] Vérifier que les routes API ont aussi les protections nécessaires.
- [ ] Tester une URL protégée sans connexion.
- [ ] Tester une action avec un compte qui n'a pas le droit.
- [ ] Vérifier qu'un utilisateur ne peut pas modifier son propre rôle depuis un formulaire de profil.

---

# 6. Gestion des propriétaires

## 6.1 Liste et détail

- [x] Le modèle `Proprietaire` existe.
- [x] Le contrôleur `ProprietaireController` existe.
- [x] La route GET `/proprietaires` existe.
- [x] La liste des propriétaires est affichée depuis SQLite.
- [ ] Vérifier les colonnes affichées.
- [ ] Ajouter un lien pour ouvrir le détail d'un propriétaire.
- [ ] Créer la page de détail.
- [ ] Afficher les animaux liés à ce propriétaire.
- [ ] Afficher un message si le propriétaire n'a aucun animal.
- [ ] Afficher une page 404 si le propriétaire demandé n'existe pas.

## 6.2 Ajouter un propriétaire

- [ ] Créer la route GET du formulaire d'ajout.
- [ ] Créer la route POST d'enregistrement.
- [ ] Créer le formulaire.
- [ ] Définir les champs nécessaires selon le cahier des charges : nom, prénom, téléphone, email, adresse.
- [ ] Vérifier les champs obligatoires côté serveur.
- [ ] Vérifier le format de l'email lorsqu'il est renseigné.
- [ ] Vérifier les données du téléphone selon une règle décidée.
- [ ] Conserver les valeurs saisies si le formulaire contient une erreur.
- [ ] Afficher les erreurs près des champs concernés.
- [ ] Enregistrer avec une requête préparée.
- [ ] Afficher un message de succès.
- [ ] Tester un ajout valide.
- [ ] Tester un formulaire invalide.

## 6.3 Modifier et supprimer un propriétaire

- [ ] Créer la page de modification.
- [ ] Charger les données du propriétaire à modifier.
- [ ] Créer la route POST de modification.
- [ ] Valider les données côté serveur.
- [ ] Enregistrer les modifications avec une requête préparée.
- [ ] Afficher un message de succès.
- [ ] Ajouter une confirmation avant suppression.
- [ ] Définir ce qui se passe si le propriétaire possède encore des animaux.
- [ ] Empêcher une suppression qui rendrait les relations incohérentes.
- [ ] Tester la modification.
- [ ] Tester la suppression et les données liées.

---

# 7. Gestion des animaux

## 7.1 Liste et détail

- [x] La table `animaux` existe.
- [ ] Créer ou vérifier le modèle `Animal`.
- [ ] Créer `AnimalController`.
- [ ] Créer la route GET `/animaux`.
- [ ] Afficher la liste depuis SQLite.
- [ ] Afficher le nom, l'espèce, la race et le propriétaire.
- [ ] Ajouter un lien vers le détail.
- [ ] Créer la page de détail d'un animal.
- [ ] Afficher les informations du propriétaire.
- [ ] Afficher l'historique des consultations.
- [ ] Afficher une page 404 si l'animal n'existe pas.

## 7.2 Ajouter et modifier un animal

- [ ] Créer le formulaire d'ajout.
- [ ] Afficher les propriétaires disponibles dans le formulaire.
- [ ] Vérifier que le propriétaire choisi existe.
- [ ] Définir les champs nécessaires : nom, espèce, race, sexe, date de naissance.
- [ ] Vérifier les champs obligatoires.
- [ ] Vérifier la date de naissance.
- [ ] Enregistrer avec une requête préparée.
- [ ] Créer le formulaire de modification.
- [ ] Vérifier les données avant modification.
- [ ] Enregistrer les modifications avec une requête préparée.
- [ ] Afficher les messages de succès et d'erreur.
- [ ] Tester l'ajout et la modification.

## 7.3 Supprimer et gérer la photo

- [ ] Définir les droits de suppression.
- [ ] Ajouter une confirmation avant suppression.
- [ ] Définir le comportement si l'animal possède déjà des consultations.
- [ ] Confirmer si une photo est exigée par le cahier des charges.
- [ ] Si une photo est prévue, vérifier le type et la taille du fichier côté serveur.
- [ ] Prévoir une image par défaut si aucune photo n'est fournie.
- [ ] Tester l'affichage avec et sans photo.

---

# 8. Gestion des consultations

## 8.1 Liste et détail

- [x] La table `consultations` existe.
- [ ] Créer ou vérifier le modèle `Consultation`.
- [ ] Créer `ConsultationController`.
- [ ] Créer la liste des consultations.
- [ ] Afficher la date, l'animal, le vétérinaire et le motif.
- [ ] Créer la page de détail.
- [ ] Afficher le diagnostic, le traitement et les notes.
- [ ] Afficher les informations de l'animal et de son propriétaire.
- [ ] Afficher une page 404 si la consultation n'existe pas.

## 8.2 Ajouter et modifier une consultation

- [ ] Créer le formulaire d'ajout.
- [ ] Charger les animaux disponibles.
- [ ] Vérifier que l'animal choisi existe.
- [ ] Associer la consultation à l'utilisateur connecté si nécessaire.
- [ ] Vérifier la date et le motif.
- [ ] Prévoir les champs diagnostic, traitement et notes.
- [ ] Enregistrer avec une requête préparée.
- [ ] Créer le formulaire de modification.
- [ ] Vérifier les droits avant modification.
- [ ] Afficher les messages de succès et d'erreur.
- [ ] Tester la création et la modification.

## 8.3 Suppression et historique

- [ ] Définir les rôles autorisés à supprimer une consultation.
- [ ] Ajouter une confirmation avant suppression.
- [ ] Définir si la suppression est logique ou définitive.
- [ ] Vérifier que l'historique de l'animal reste cohérent.
- [ ] Tester un animal avec plusieurs consultations.

---

# 9. Fonctionnalités supplémentaires — selon le cahier des charges

> Ne pas commencer ces modules avant d'avoir confirmé qu'ils sont demandés.

## 9.1 Rendez-vous

- [ ] Confirmer que la gestion des rendez-vous est exigée.
- [ ] Définir les informations d'un rendez-vous.
- [ ] Définir les statuts possibles.
- [ ] Créer la table et les relations nécessaires.
- [ ] Créer la liste et le détail des rendez-vous.
- [ ] Créer l'ajout et la modification.
- [ ] Vérifier les conflits de date et d'horaire si nécessaire.
- [ ] Définir les droits d'accès.
- [ ] Tester le parcours complet.

## 9.2 Produits, services, stock, commandes et factures

- [ ] Confirmer les modules réellement demandés.
- [ ] Définir les entités et leurs relations.
- [ ] Définir les règles de prix et de quantité.
- [ ] Définir les droits de consultation et de modification.
- [ ] Développer uniquement les modules confirmés.
- [ ] Tester les calculs et les changements de stock, si concernés.

---

# 10. Recherche, tri, filtres et pagination

## 10.1 Propriétaires

- [ ] Rechercher par nom ou prénom.
- [ ] Ajouter les autres critères utiles confirmés.
- [ ] Trier par une colonne autorisée.
- [ ] Ajouter la pagination.
- [ ] Conserver les critères lors du changement de page.
- [ ] Afficher le nombre de résultats.
- [ ] Afficher un message si aucun résultat ne correspond.

## 10.2 Animaux

- [ ] Rechercher par nom.
- [ ] Filtrer par espèce.
- [ ] Filtrer par propriétaire.
- [ ] Trier par une colonne autorisée.
- [ ] Ajouter la pagination.
- [ ] Conserver les filtres dans l'adresse.
- [ ] Afficher un message si aucun résultat ne correspond.

## 10.3 Consultations

- [ ] Rechercher par animal ou motif.
- [ ] Filtrer par période.
- [ ] Filtrer par vétérinaire si nécessaire.
- [ ] Trier par date.
- [ ] Ajouter la pagination.
- [ ] Conserver les filtres dans l'adresse.
- [ ] Afficher un message si aucun résultat ne correspond.

## 10.4 Vérifications

- [ ] Utiliser des requêtes préparées pour les valeurs recherchées.
- [ ] Autoriser uniquement des colonnes de tri définies à l'avance.
- [ ] Vérifier les valeurs de page et de limite.
- [ ] Tester avec plusieurs enregistrements.
- [ ] Vérifier que plusieurs filtres fonctionnent ensemble.

---

# 11. Tableau de bord

- [ ] Confirmer les indicateurs attendus.
- [ ] Définir les chiffres réellement utiles à la clinique.
- [ ] Afficher le nombre de propriétaires.
- [ ] Afficher le nombre d'animaux.
- [ ] Afficher le nombre de consultations.
- [ ] Afficher les consultations récentes ou du jour si demandé.
- [ ] Ajouter une période de sélection si nécessaire.
- [ ] Protéger l'accès au tableau de bord.
- [ ] Vérifier les requêtes SQL.
- [ ] Afficher un état vide lorsqu'il n'y a pas de données.
- [ ] Comparer les chiffres du tableau de bord avec les listes.

---

# 12. Interface et navigation

## 12.1 Navigation

- [ ] Créer une navigation principale cohérente.
- [ ] Ajouter les liens vers l'accueil, les propriétaires, les animaux et les consultations.
- [ ] Afficher le nom de l'utilisateur connecté.
- [ ] Afficher uniquement les liens autorisés pour son rôle.
- [ ] Ajouter le bouton de déconnexion.
- [ ] Ajouter un fil d'Ariane sur les pages de détail et les formulaires.
- [ ] Vérifier les liens et les routes.
- [ ] Tester le bouton retour et le rafraîchissement du navigateur.

## 12.2 Design et affichage

- [ ] Choisir les couleurs du projet.
- [ ] Choisir les polices.
- [ ] Définir un style commun pour les boutons.
- [ ] Définir un style commun pour les formulaires.
- [ ] Définir un style commun pour les tableaux.
- [ ] Uniformiser les titres et les espacements.
- [ ] Adapter les pages aux téléphones.
- [ ] Vérifier la lisibilité et le contraste.
- [ ] Ajouter un message lorsqu'une liste est vide.
- [ ] Ajouter des messages de succès et d'erreur compréhensibles.
- [ ] Ne pas afficher de traces techniques à l'utilisateur.

---

# 13. Sécurité et qualité

## 13.1 Sécurité

- [x] La connexion utilise une requête préparée.
- [x] Le mot de passe est vérifié avec `password_verify()`.
- [x] La session est régénérée après connexion.
- [x] Le formulaire de connexion contient un jeton CSRF.
- [ ] Vérifier le jeton CSRF sur chaque formulaire POST qui modifie des données.
- [ ] Vérifier les droits côté serveur pour chaque action protégée.
- [ ] Vérifier que les données affichées dans Twig sont échappées.
- [ ] Valider les données reçues côté serveur.
- [ ] Vérifier les droits avant d'utiliser un identifiant reçu depuis le navigateur.
- [ ] Ne jamais enregistrer un mot de passe en clair.
- [ ] Ne jamais afficher les mots de passe ou jetons dans les messages.
- [ ] Vérifier les en-têtes de sécurité existants.
- [ ] Tester le comportement après expiration ou suppression de session.

## 13.2 Qualité du code

- [ ] Les routes restent dans le fichier de routes prévu.
- [ ] Les contrôleurs gèrent les requêtes et les réponses.
- [ ] Les modèles gèrent l'accès aux données.
- [ ] Les vues gèrent l'affichage.
- [ ] Le SQL n'est pas mélangé au HTML des vues.
- [ ] Le code répété est limité.
- [ ] Les noms de variables et de méthodes sont compréhensibles.
- [ ] Vérifier la syntaxe PHP après chaque modification.
- [ ] Corriger les erreurs affichées dans le navigateur ou les journaux.
- [ ] Vérifier que le projet fonctionne après un nouveau clone.

---

# 14. Tests complets

## 14.1 Authentification et droits

- [ ] Connexion avec un compte valide.
- [ ] Connexion avec un mauvais mot de passe.
- [ ] Connexion avec un email inexistant.
- [ ] Accès à une page protégée sans connexion.
- [ ] Déconnexion.
- [ ] Accès à une page protégée après déconnexion.
- [ ] Vérification des accès avec chaque rôle.

## 14.2 Propriétaires

- [ ] Liste.
- [ ] Détail existant.
- [ ] Identifiant inexistant.
- [ ] Ajout valide.
- [ ] Formulaire invalide.
- [ ] Modification.
- [ ] Suppression et contrôle des données liées.
- [ ] Recherche et pagination.

## 14.3 Animaux

- [ ] Liste.
- [ ] Détail existant.
- [ ] Identifiant inexistant.
- [ ] Ajout avec un propriétaire existant.
- [ ] Refus d'un propriétaire inexistant.
- [ ] Modification.
- [ ] Suppression et contrôle des consultations liées.
- [ ] Historique des consultations.

## 14.4 Consultations

- [ ] Liste.
- [ ] Détail existant.
- [ ] Identifiant inexistant.
- [ ] Ajout avec un animal existant.
- [ ] Refus d'un animal inexistant.
- [ ] Modification selon les droits.
- [ ] Suppression selon la règle choisie.
- [ ] Historique de l'animal.

## 14.5 Tests généraux

- [ ] Tester les formulaires vides.
- [ ] Tester les données invalides.
- [ ] Tester les URL saisies directement.
- [ ] Tester le rafraîchissement.
- [ ] Tester le retour du navigateur.
- [ ] Tester sur ordinateur et téléphone.
- [ ] Corriger les problèmes et refaire les tests.

---

# 15. Documentation et livraison

- [ ] Mettre à jour `README.md`.
- [ ] Indiquer les prérequis.
- [ ] Expliquer l'installation des dépendances.
- [ ] Expliquer la configuration.
- [ ] Expliquer la création de la base.
- [ ] Expliquer le lancement du projet.
- [ ] Documenter les comptes de démonstration.
- [ ] Documenter les rôles et leurs droits.
- [ ] Ajouter le schéma de la base.
- [ ] Ajouter les maquettes ou captures demandées.
- [ ] Vérifier que les deux membres savent installer et lancer le projet.
- [ ] Vérifier que les deux membres savent expliquer les fonctionnalités.
- [ ] Préparer un scénario de démonstration.
- [ ] Vérifier que le dépôt Git est propre.
- [ ] Envoyer les derniers commits sur GitHub.

---

# 16. Journal de travail

| Date | Membres | Travail réalisé | Test / résultat | Prochaine tâche |
|---|---|---|---|---|
| 07/12/2026 | ETU 4252 et ETU 4328 | Installation et démarrage du projet, premières étapes FlightPHP et base SQLite | Projet lancé localement | Continuer les fonctionnalités métier |
| 08/12/2026 | ETU 4252 | Connexion, middleware de protection et routes protégées | Connexion testée ; accès sans connexion redirigé vers `/login` | Déconnexion et rôles |

---

# 17. Répartition des tâches

> À compléter ensemble. Ne pas attribuer une tâche à un membre sans son accord.

| Tâche | Responsable | Statut | Remarque |
|---|---|---|---|
| Base de données et migrations | À définir | En cours | Schéma initial présent |
| Authentification | À définir | En cours | Connexion réalisée |
| Rôles et permissions | À définir | En cours | Rôles à confirmer |
| Propriétaires | À définir | En cours | Liste existante |
| Animaux | À définir | À faire | À commencer |
| Consultations | À définir | À faire | À commencer |
| Modules supplémentaires | À définir | À confirmer | Selon le cahier des charges |
| Recherche et pagination | À définir | À faire | À planifier |
| Tableau de bord | À définir | À faire | Indicateurs à confirmer |
| Interface et design | À définir | À faire | À planifier |
| Tests et documentation | Les deux | À faire | Validation commune |

---

# 18. Prochaine séance : ordre précis

Faire une tâche à la fois et tester avant de passer à la suivante.

- [ ] **Tâche 1 :** vérifier les fichiers actuels `AuthController.php`, `AuthMiddleware.php`, `routes.php` et le fonctionnement de la session.
- [ ] **Tâche 2 :** créer la déconnexion avec une route POST et une vérification CSRF.
- [ ] **Tâche 3 :** ajouter le bouton de déconnexion dans la navigation.
- [ ] **Tâche 4 :** tester la déconnexion et l'accès aux pages après déconnexion.
- [ ] **Tâche 5 :** confirmer les rôles définitifs avec le cahier des charges.
- [ ] **Tâche 6 :** terminer le CRUD des propriétaires : détail, ajout, modification, suppression et tests.
- [ ] **Tâche 7 :** commencer le CRUD des animaux.
- [ ] **Tâche 8 :** commencer le CRUD des consultations.

## Règle de validation d'une fonctionnalité

Une fonctionnalité est considérée comme terminée uniquement lorsque :

1. Le code est écrit.
2. Le test correspondant fonctionne.
3. Les droits d'accès sont vérifiés.
4. Les erreurs possibles sont traitées.
5. Les deux membres comprennent ce qui a été fait.
6. Le travail est enregistré dans Git.
