# CAHIER DES CHARGES — VETCARE
## Application web de gestion d’une clinique vétérinaire

# 1. Présentation générale du projet

## 1.1. Contexte

La gestion d’une clinique vétérinaire nécessite le suivi de plusieurs activités : la gestion des propriétaires et de leurs animaux, la prise de rendez-vous, les consultations, les traitements, les médicaments, les stocks ainsi que la facturation.

Lorsque ces informations sont gérées manuellement ou dans plusieurs outils différents, leur suivi peut devenir compliqué et entraîner des erreurs ou des pertes de temps.

Le projet VetCare consiste à développer une application web permettant de centraliser et de faciliter la gestion des activités d’une clinique vétérinaire.

L’application propose deux espaces complémentaires :
- Un espace public destiné aux visiteurs et aux propriétaires d’animaux.
- Un espace professionnel réservé au personnel de la clinique.

## 1.2. Objectif général

L’objectif principal de VetCare est de moderniser et de simplifier la gestion d’une clinique vétérinaire grâce à une application web centralisée, accessible et sécurisée.

## 1.3. Objectifs spécifiques

L’application doit permettre de :
- Présenter la clinique, ses services et son équipe vétérinaire.
- Permettre aux visiteurs de prendre un rendez-vous en ligne.
- Permettre aux propriétaires de consulter les informations de leur rendez-vous.
- Gérer les propriétaires et leurs animaux.
- Organiser les rendez-vous selon les disponibilités des vétérinaires.
- Enregistrer et suivre les consultations vétérinaires.
- Gérer les traitements, les prescriptions et les médicaments.
- Suivre les mouvements et les quantités de stock.
- Établir les factures et enregistrer les paiements.
- Fournir des tableaux de bord adaptés aux différents utilisateurs.
- Garantir la sécurité et la confidentialité des données.

# 2. Organisation du projet

## 2.1. Organisation générale

Le projet VetCare est réalisé dans le cadre d'un travail en binôme.

Les deux membres participent à la conception, au développement, à l'intégration, aux tests et à la documentation de l'application.

Le développement suit une approche progressive afin de garantir la cohérence entre les différents modules.

Les principales étapes sont :
- Analyse des besoins d'une clinique vétérinaire.
- Définition des fonctionnalités attendues.
- Conception de la structure de l'application et de la base de données.
- Développement de l'interface publique et de l'espace professionnel.
- Intégration des différents modules.
- Réalisation des tests fonctionnels et techniques.
- Correction des erreurs et amélioration de l'application.
- Préparation de la documentation et de la démonstration finale.

Le code source est géré à l'aide de Git et partagé sur GitHub afin d'assurer le suivi des modifications et de faciliter la collaboration.

## 2.2. Organisation de l'application

VetCare est une application web unique composée de deux espaces :

**Espace public :**
- Accessible sans authentification.
- Destiné aux visiteurs et aux propriétaires d'animaux.
- Permet de découvrir la clinique et d'effectuer certaines démarches en ligne.

**Espace professionnel :**
- Accessible après authentification.
- Réservé au personnel autorisé.
- Propose des fonctionnalités selon le rôle de chaque utilisateur.

# 3. Acteurs et rôles de l'application

L'application distingue quatre catégories d'acteurs.

## 3.1. Visiteur

Le visiteur est une personne qui consulte le site public sans disposer d'un compte professionnel.

Il peut :
- Consulter la page d'accueil.
- Découvrir la présentation de la clinique.
- Consulter les services proposés.
- Découvrir les vétérinaires et leurs spécialités.
- Consulter les horaires de travail de chaque vétérinaire.
- Consulter les informations de contact et la localisation de la clinique.
- Prendre un rendez-vous en ligne.
- Consulter l'état de son rendez-vous à l'aide d'une référence et de son numéro de téléphone.
- Annuler un rendez-vous selon les conditions définies.

## 3.2. Vétérinaire

Le vétérinaire est responsable du suivi médical des animaux.

Il peut :
- Consulter son tableau de bord personnel.
- Consulter son planning de rendez-vous.
- Visualiser les rendez-vous du jour et à venir.
- Consulter les informations des propriétaires et des animaux.
- Signaler l'arrivée d'un animal.
- Consulter l'historique médical d'un animal.
- Effectuer une consultation.
- Enregistrer les symptômes observés.
- Établir un diagnostic.
- Définir un traitement.
- Ajouter des prescriptions.
- Enregistrer les observations médicales.
- Terminer une consultation.
- Modifier le statut du rendez-vous en « Terminé » lorsque la consultation est achevée.
- Signaler l'absence d'un patient.

Le vétérinaire peut également consulter ses informations professionnelles et ses horaires de travail.

## 3.3. Secrétaire

Le secrétaire assure l'organisation administrative et l'accueil des clients.

Il peut :
- Consulter son tableau de bord.
- Gérer les propriétaires.
- Gérer les animaux.
- Consulter et organiser les rendez-vous.
- Enregistrer l'arrivée des patients.
- Confirmer ou annuler les rendez-vous selon les règles de gestion.
- Consulter les informations des consultations.
- Gérer les médicaments et les produits disponibles.
- Suivre les entrées et les sorties de stock.
- Établir les factures.
- Ajouter plusieurs lignes à une facture.
- Enregistrer les paiements.
- Consulter les factures et les reçus.
- Imprimer les factures et les reçus.

Le secrétaire ne peut pas modifier librement un diagnostic ou un traitement médical sans validation du vétérinaire concerné.

## 3.4. Administrateur

L'administrateur assure la gestion générale et la supervision de l'application.

Il peut :
- Accéder à son tableau de bord.
- Créer et gérer les comptes du personnel.
- Modifier les informations des utilisateurs.
- Attribuer les rôles et les permissions.
- Superviser les activités de la clinique.
- Consulter les statistiques générales.
- Consulter l'historique des opérations.
- Gérer les paramètres généraux de l'application.
- Superviser les différents modules.

# 4. Description des fonctionnalités

## 4.1. Accueil et présentation de la clinique

La partie publique doit proposer une interface claire et accessible.

Elle comprend :
- Une page d'accueil présentant VetCare.
- Une présentation de la clinique.
- Une section consacrée aux services vétérinaires.
- Une section présentant les vétérinaires.
- Les spécialités de chaque vétérinaire.
- Les jours et horaires de disponibilité.
- Une section de contact.
- Les coordonnées et la localisation de la clinique.
- Un bouton permettant d'accéder à l'espace professionnel.
- Un bouton permettant de prendre un rendez-vous.

## 4.2. Prise de rendez-vous en ligne

Le visiteur doit pouvoir prendre un rendez-vous sans créer de compte professionnel.

Le formulaire de réservation doit contenir :

**Informations du propriétaire :**
- Nom.
- Prénom.
- Numéro de téléphone.
- Adresse.
- Adresse e-mail facultative.

**Informations de l'animal :**
- Nom.
- Espèce.
- Race.
- Sexe.
- Date de naissance ou âge.
- Motif du rendez-vous.

**Informations du rendez-vous :**
- Vétérinaire souhaité.
- Date souhaitée.
- Heure disponible.

Le visiteur doit pouvoir choisir un vétérinaire précis ou sélectionner une option permettant de laisser la clinique choisir le vétérinaire disponible, si cette option est proposée.

Le système doit :
- Vérifier les disponibilités du vétérinaire sélectionné.
- Respecter les horaires de travail de chaque vétérinaire.
- Empêcher la réservation de deux rendez-vous sur le même créneau.
- Générer une référence unique pour chaque demande de rendez-vous.
- Enregistrer la demande dans la base de données.
- Informer le visiteur de la réception de sa demande.

Une demande reçue ne signifie pas automatiquement que le rendez-vous est confirmé.

Le statut du rendez-vous doit permettre de distinguer une demande en attente d'un rendez-vous confirmé.

## 4.3. Consultation et annulation d'un rendez-vous

Le propriétaire doit pouvoir consulter son rendez-vous en renseignant :
- Sa référence de réservation.
- Son numéro de téléphone.

Le système doit afficher les informations essentielles du rendez-vous et son statut.

Concernant l'annulation :
- Le propriétaire peut annuler son rendez-vous en ligne lorsqu'il reste au moins 24 heures avant l'heure prévue.
- Si le délai est inférieur à 24 heures, il doit contacter directement la clinique.
- L'annulation doit être enregistrée dans le système.

## 4.4. Gestion des propriétaires

Le module de gestion des propriétaires permet de :
- Ajouter un propriétaire.
- Consulter la liste des propriétaires.
- Modifier les informations d'un propriétaire.
- Consulter les détails d'un propriétaire.
- Rechercher un propriétaire.
- Filtrer et trier les résultats.
- Consulter les animaux associés à un propriétaire.
- Consulter l'historique de ses rendez-vous.

## 4.5. Gestion des animaux

Le module de gestion des animaux permet de :
- Ajouter un animal.
- Consulter la liste des animaux.
- Modifier les informations d'un animal.
- Consulter les détails d'un animal.
- Ajouter une image de l'animal.
- Associer chaque animal à son propriétaire.
- Consulter son historique médical.
- Consulter ses consultations et ses traitements.

Chaque animal doit posséder un identifiant unique généré automatiquement.

Les informations principales comprennent :
- Identifiant.
- Nom.
- Espèce.
- Race.
- Sexe.
- Date de naissance.
- Image.
- Propriétaire associé.

## 4.6. Gestion des rendez-vous

Le module de gestion des rendez-vous permet de :
- Consulter la liste des rendez-vous.
- Enregistrer un nouveau rendez-vous.
- Modifier un rendez-vous.
- Consulter les détails d'un rendez-vous.
- Confirmer une demande.
- Annuler un rendez-vous.
- Identifier les patients arrivés.
- Signaler les absences.
- Consulter les rendez-vous par date.
- Filtrer les rendez-vous par vétérinaire ou par statut.

Les statuts possibles sont :
- En attente.
- Confirmé.
- En cours.
- Terminé.
- Annulé.
- Absent.

## 4.7. Gestion des consultations

Le module de consultation permet au vétérinaire de suivre les soins médicaux effectués sur les animaux.

Une consultation doit contenir :
- L'animal concerné.
- Le vétérinaire responsable.
- La date de consultation.
- Le motif.
- Les symptômes.
- Le diagnostic.
- Le traitement.
- Les prescriptions.
- Les observations médicales.

Le système doit permettre :
- La création d'une consultation.
- La modification des informations médicales autorisées.
- La consultation des détails.
- Le suivi des consultations précédentes.
- La consultation de l'historique médical de chaque animal.

Une consultation terminée doit être conservée dans l'historique de l'animal.

## 4.8. Gestion des médicaments et des stocks

Le module de gestion des médicaments permet de :
- Ajouter un médicament.
- Consulter la liste des médicaments.
- Modifier les informations d'un médicament.
- Consulter les détails.
- Enregistrer les entrées de stock.
- Enregistrer les sorties de stock.
- Suivre les quantités disponibles.
- Identifier les produits dont le stock est faible.
- Consulter l'historique des mouvements de stock.

Chaque médicament peut contenir :
- Nom.
- Description.
- Prix.
- Quantité disponible.
- Seuil minimal de stock.
- Date de péremption, si nécessaire.

Les mouvements de stock doivent être enregistrés afin de conserver une trace des entrées et des sorties.

La diminution du stock doit se produire lorsque le médicament ou le produit est réellement délivré ou vendu, et non simplement lorsqu'il est prescrit.

## 4.9. Gestion de la facturation

Le module de facturation permet d'établir les factures liées aux prestations de la clinique.

Une facture peut contenir plusieurs lignes :
- Consultation.
- Médicaments.
- Produits et accessoires.
- Autres prestations.
- Articles libres, comme un sachet ou un produit ponctuel.

Chaque ligne doit contenir une désignation, une quantité, un prix unitaire et un montant total.

Le système doit :
- Générer une facture.
- Associer la facture à un propriétaire.
- Associer la facture à une consultation, si nécessaire.
- Calculer automatiquement les montants.
- Enregistrer les paiements.
- Permettre les paiements partiels.
- Afficher le montant total, le montant payé et le reste à payer.
- Imprimer la facture.
- Générer un reçu de paiement.

Les statuts de paiement sont :
- Non payé.
- Partiellement payé.
- Payé.

Les factures et les paiements doivent être conservés dans l'historique.

## 4.10. Tableaux de bord

Chaque utilisateur professionnel doit disposer d'un tableau de bord adapté à son rôle.

**Tableau de bord du vétérinaire :**
- Rendez-vous du jour.
- Rendez-vous à venir.
- Consultations en cours.
- Consultations terminées.
- Planning personnel.

**Tableau de bord du secrétaire :**
- Nombre de rendez-vous du jour.
- Demandes en attente.
- Patients arrivés.
- Factures non payées.
- Paiements enregistrés.
- Alertes de stock.

**Tableau de bord de l'administrateur :**
- Nombre total de propriétaires.
- Nombre total d'animaux.
- Nombre de consultations.
- Nombre de rendez-vous.
- Statistiques financières.
- Activité générale de la clinique.
- Gestion des utilisateurs.

## 4.11. Recherche, tri et pagination

Pour faciliter la consultation des informations, les principales listes doivent proposer :
- Une fonction de recherche.
- Un système de tri.
- Des filtres adaptés aux données.
- Une pagination pour les longues listes.

Ces fonctionnalités concernent notamment les propriétaires, les animaux, les rendez-vous, les consultations, les médicaments et les factures.

## 4.12. Gestion des archives et de la corbeille

L'application doit permettre de conserver l'historique des données importantes.

Les éléments supprimés ou archivés doivent pouvoir être consultés selon les permissions accordées.

La suppression définitive doit être limitée aux utilisateurs autorisés.

Les données médicales, les factures, les paiements et les mouvements de stock doivent conserver une trace cohérente de leur historique.

# 5. Règles de gestion

Les règles suivantes doivent être respectées par l'application :
1. Chaque utilisateur professionnel doit posséder un compte personnel.
2. Chaque utilisateur doit accéder uniquement aux fonctionnalités autorisées par son rôle.
3. Un visiteur peut prendre un rendez-vous sans posséder de compte professionnel.
4. Chaque rendez-vous doit être associé à un propriétaire et à un animal.
5. Chaque animal doit être associé à un propriétaire.
6. Chaque animal doit posséder un identifiant unique.
7. Un vétérinaire ne peut recevoir deux rendez-vous sur un même créneau.
8. Les rendez-vous doivent respecter les horaires de disponibilité des vétérinaires.
9. Une demande de rendez-vous doit être distinguée d'un rendez-vous confirmé.
10. Un rendez-vous ne peut être considéré comme terminé que lorsque la consultation est achevée.
11. Une consultation doit être associée à un animal et à un vétérinaire.
12. Les informations médicales doivent être protégées contre les modifications non autorisées.
13. Une prescription ne doit pas entraîner automatiquement une sortie de stock.
14. Toute entrée ou sortie de stock doit être enregistrée.
15. Une facture peut contenir plusieurs lignes.
16. Le système doit prendre en charge les paiements partiels.
17. Les montants restants à payer doivent être calculés automatiquement.
18. Les factures et les paiements doivent être conservés dans l'historique.
19. L'annulation en ligne d'un rendez-vous par le propriétaire est autorisée uniquement lorsqu'il reste au moins 24 heures avant l'heure prévue.
20. Les opérations sensibles doivent être réservées aux utilisateurs disposant des permissions nécessaires.

# 6. Conception de la base de données

La base de données doit permettre de gérer les différentes informations de la clinique et leurs relations.

Les principales entités sont :

| Entité | Description |
|---|---|
| Utilisateurs | Comptes du personnel et rôles |
| Propriétaires | Informations des clients |
| Animaux | Informations des animaux suivis |
| Rendez-vous | Réservations et planification |
| Consultations | Informations médicales |
| Prescriptions | Traitements prescrits |
| Médicaments | Informations des médicaments |
| Stocks | Quantités disponibles |
| Mouvements de stock | Entrées et sorties |
| Factures | Documents de facturation |
| Lignes de facture | Détails des prestations facturées |
| Paiements | Historique des règlements |
| Horaires vétérinaires | Disponibilités des vétérinaires |
| Archives | Conservation des éléments archivés |

Les principales relations sont :
- Un propriétaire peut posséder plusieurs animaux.
- Un animal peut avoir plusieurs rendez-vous.
- Un animal peut avoir plusieurs consultations.
- Un vétérinaire peut gérer plusieurs rendez-vous.
- Un vétérinaire peut effectuer plusieurs consultations.
- Une consultation peut contenir plusieurs prescriptions.
- Une facture peut contenir plusieurs lignes.
- Une facture peut recevoir plusieurs paiements.
- Un médicament peut être associé à plusieurs mouvements de stock.

Les relations doivent être définies à l'aide de clés primaires et de clés étrangères afin de garantir la cohérence des données.

# 7. Technologies utilisées

| Technologie | Utilisation |
|---|---|
| PHP | Langage de programmation côté serveur |
| FlightPHP | Micro-framework pour la gestion des routes |
| SQLite | Système de gestion de base de données |
| Twig | Moteur de templates pour les interfaces |
| HTML5 | Structure des pages web |
| CSS3 | Mise en forme et design |
| JavaScript | Interactions côté client |
| Composer | Gestion des dépendances PHP |
| Git | Gestion des versions |
| GitHub | Hébergement et partage du code source |

## 7.1. Architecture technique

L'application adopte une architecture organisée en plusieurs couches :
- Modèles : gestion des données et interactions avec la base de données.
- Contrôleurs : traitement des requêtes et gestion de la logique applicative.
- Vues : affichage des interfaces à l'aide de Twig.
- Routes : définition des chemins d'accès aux différentes fonctionnalités.
- Base de données : stockage des informations.

Cette organisation facilite la maintenance, l'évolution et la compréhension du projet.

# 8. Sécurité et confidentialité

La sécurité constitue un élément essentiel de VetCare, car l'application contient des informations personnelles et médicales.

Les mesures suivantes doivent être mises en place :
- Authentification des utilisateurs professionnels.
- Stockage sécurisé des mots de passe à l'aide d'un algorithme de hachage adapté, comme bcrypt ou Argon2.
- Gestion des sessions.
- Vérification des permissions côté serveur.
- Protection contre les injections SQL grâce aux requêtes préparées.
- Validation des données reçues depuis les formulaires.
- Protection contre les attaques XSS.
- Protection contre les attaques CSRF.
- Limitation de l'accès aux informations sensibles.
- Contrôle des fichiers envoyés par les utilisateurs.
- Conservation de l'historique des opérations importantes.

L'authentification permet d'identifier un utilisateur, tandis que l'autorisation détermine les fonctionnalités auxquelles il peut accéder.

# 9. Interface utilisateur et ergonomie

L'interface doit être simple, moderne et facile à utiliser.

Les principales exigences sont :
- Une navigation claire.
- Une organisation cohérente des menus.
- Des formulaires faciles à remplir.
- Des tableaux lisibles.
- Des boutons d'action compréhensibles.
- Des messages de confirmation et d'erreur.
- Une présentation adaptée aux différents rôles.
- Une interface responsive permettant une utilisation sur ordinateur, tablette et téléphone.

L'identité visuelle doit refléter le domaine vétérinaire et inspirer confiance aux visiteurs et aux professionnels.

# 10. Tests et validation

L'application doit être testée afin de vérifier son bon fonctionnement.

Les tests concernent notamment :

## 10.1. Tests fonctionnels
- Création et modification d'un propriétaire.
- Ajout et modification d'un animal.
- Prise de rendez-vous.
- Vérification des disponibilités.
- Consultation et annulation d'un rendez-vous.
- Création d'une consultation.
- Enregistrement d'une prescription.
- Gestion des médicaments.
- Mise à jour du stock.
- Création d'une facture.
- Enregistrement d'un paiement.

## 10.2. Tests de sécurité
- Vérification de l'authentification.
- Vérification des permissions selon les rôles.
- Vérification de l'accès aux pages protégées.
- Vérification de la validation des données.
- Vérification de la protection des informations sensibles.

## 10.3. Tests techniques
- Vérification des routes.
- Vérification des interactions avec la base de données.
- Vérification de l'affichage des pages.
- Vérification des fonctionnalités de recherche, tri et pagination.
- Vérification de la cohérence entre les différents modules.

# 11. Niveaux de réalisation du projet

Pour organiser progressivement le développement, les fonctionnalités sont réparties en trois niveaux.

**Niveau 1 : Fonctionnalités fondamentales**
- Authentification.
- Gestion des utilisateurs.
- Gestion des rôles.
- Gestion des propriétaires.
- Gestion des animaux.
- Gestion des consultations.
- Navigation générale de l'application.

**Niveau 2 : Fonctionnalités de gestion avancées**
- Gestion des rendez-vous.
- Gestion des médicaments.
- Gestion des stocks.
- Gestion de la facturation.
- Gestion des paiements.
- Recherche, tri et pagination.
- Archives et corbeille.
- Préférences utilisateur.

**Niveau 3 : Améliorations et fonctionnalités complémentaires**
- Présentation publique avancée de la clinique.
- Réservation de rendez-vous sans compte professionnel.
- Consultation publique des rendez-vous.
- Gestion détaillée des horaires des vétérinaires.
- Tableaux de bord avancés.
- Statistiques générales.
- Amélioration du suivi des activités.
- Optimisation de l'interface et de l'expérience utilisateur.

# 12. Livrables attendus

À la fin du projet, les livrables prévus sont :
- Le code source complet de l'application VetCare.
- La base de données et sa structure.
- Les scripts de création et de migration de la base de données.
- Les interfaces publiques et professionnelles.
- Les fonctionnalités de gestion développées.
- Les comptes de test nécessaires à la démonstration.
- La documentation technique.
- Le cahier des charges.
- Le guide d'utilisation.
- Le dépôt GitHub contenant le projet.

# 13. Scénarios de démonstration

Pour vérifier le fonctionnement général de l'application, plusieurs scénarios peuvent être présentés.

## Scénario 1 : Visiteur

1. Accéder à la page d'accueil.
2. Consulter les services de la clinique.
3. Découvrir les vétérinaires et leurs disponibilités.
4. Choisir un vétérinaire.
5. Remplir le formulaire de rendez-vous.
6. Recevoir une référence de réservation.
7. Consulter l'état du rendez-vous.
8. Annuler le rendez-vous si les conditions sont respectées.

## Scénario 2 : Vétérinaire

1. Se connecter à l'espace professionnel.
2. Consulter son tableau de bord.
3. Afficher son planning.
4. Consulter les informations d'un animal.
5. Enregistrer une consultation.
6. Ajouter un diagnostic et un traitement.
7. Ajouter une prescription.
8. Terminer la consultation.

## Scénario 3 : Secrétaire

1. Se connecter à l'espace professionnel.
2. Consulter les rendez-vous.
3. Enregistrer l'arrivée d'un patient.
4. Consulter les informations du propriétaire et de l'animal.
5. Vérifier les médicaments disponibles.
6. Établir une facture.
7. Enregistrer un paiement.
8. Imprimer la facture ou le reçu.

## Scénario 4 : Administrateur

1. Se connecter à l'espace professionnel.
2. Consulter le tableau de bord général.
3. Créer un compte professionnel.
4. Attribuer un rôle.
5. Consulter les statistiques.
6. Superviser les activités de la clinique.

# 14. Contraintes du projet

Le développement de VetCare doit respecter plusieurs contraintes :
- Utilisation des technologies définies pour le projet.
- Organisation du code selon une architecture claire.
- Respect des règles de sécurité.
- Cohérence des données enregistrées.
- Respect des permissions des utilisateurs.
- Facilité d'utilisation de l'application.
- Compatibilité avec les navigateurs web modernes.
- Possibilité de faire évoluer l'application.

# 15. Conclusion

VetCare est une application web destinée à améliorer l'organisation et la gestion d'une clinique vétérinaire.

Grâce à ses deux espaces complémentaires, l'application permet aux visiteurs de découvrir les services de la clinique et de prendre des rendez-vous en ligne, tout en offrant aux professionnels un environnement centralisé pour gérer les activités quotidiennes.

La gestion des propriétaires, des animaux, des rendez-vous, des consultations, des médicaments, des stocks et de la facturation permet de réunir les principales opérations de la clinique dans un seul système.

L'application vise ainsi à améliorer le suivi des animaux, à faciliter le travail du personnel et à offrir un meilleur service aux propriétaires.
