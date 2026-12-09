# CAHIER DES CHARGES
## Application web de gestion d'une clinique vétérinaire — VetCare

**Établissement :** ITUniversity  
**Année :** 2026  
**Période :** Décembre 2026  
**Organisation :** Travail en binôme

**Membres du binôme :**
- RAJAONARIVELO Mihantsa — ETU4252
- RAKOTOARISOA Fanouellah — ETU4328

**Nom du projet :** VetCare  
**Domaine :** Gestion d'une clinique vétérinaire

---

# 1. Contexte et objectifs

## 1.1. Contexte

Une clinique vétérinaire doit gérer quotidiennement les informations relatives à ses clients, aux animaux qu'ils possèdent et aux consultations réalisées par les vétérinaires.

La gestion manuelle de ces informations peut entraîner des pertes de données, des difficultés de recherche et un suivi insuffisant de l'historique médical des animaux.

Pour répondre à ces besoins, notre binôme propose de développer **VetCare**, une application web destinée à faciliter la gestion administrative et le suivi des activités d'une clinique vétérinaire.

## 1.2. Objectif général

Développer une application web permettant de centraliser et de gérer les informations de la clinique vétérinaire, notamment les propriétaires, les animaux et les consultations.

## 1.3. Objectifs spécifiques

L'application devra permettre de :

- Gérer les comptes utilisateurs et leurs droits d'accès.
- Enregistrer et gérer les propriétaires des animaux.
- Enregistrer et gérer les animaux.
- Associer chaque animal à son propriétaire.
- Enregistrer les consultations vétérinaires.
- Consulter l'historique médical des animaux.
- Rechercher, trier et filtrer les informations.
- Visualiser les principales activités de la clinique à travers un tableau de bord.
- Sécuriser l'accès aux informations.

---

# 2. Organisation et technologies

## 2.1. Organisation du travail

Le projet est réalisé en binôme. Les deux membres participent à la recherche, à la conception, au développement, aux tests et à la démonstration.

Chaque membre doit être capable d'expliquer le fonctionnement général de l'application, y compris les parties développées par son binôme.

Le code source est partagé à travers un dépôt Git afin de faciliter la collaboration et le suivi des modifications.

## 2.2. Technologies utilisées

| Technologie | Utilisation |
|---|---|
| PHP 8 | Développement côté serveur |
| FlightPHP | Gestion des routes et du fonctionnement de l'application |
| SQLite | Stockage des données |
| Twig | Création des interfaces |
| Composer | Gestion des dépendances PHP |
| PHPUnit | Tests automatisés |
| PHPStan | Analyse statique du code |
| Git / GitHub | Gestion des versions et collaboration |

## 2.3. Justification des choix techniques

PHP permet de développer la logique métier côté serveur. FlightPHP fournit une structure légère pour gérer les routes et les contrôleurs. SQLite est adapté au stockage des données d'une petite application, sans nécessiter un serveur de base de données séparé.

Twig permet de séparer les vues de la logique applicative. Composer facilite la gestion des bibliothèques utilisées. PHPUnit et PHPStan contribuent respectivement à vérifier le comportement et la qualité du code.

---

# 3. Acteurs et gestion des rôles

L'application prévoit quatre rôles.

| Rôle | Description |
|---|---|
| Visiteur | Personne qui n'est pas encore connectée. |
| Utilisateur | Employé autorisé à consulter et à saisir certaines informations. |
| Gestionnaire | Responsable de la gestion quotidienne de la clinique. |
| Administrateur | Responsable des comptes utilisateurs et des droits d'accès. |

## 3.1. Matrice prévisionnelle des droits

| Fonctionnalités | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---:|---:|---:|---:|
| Consulter la page de connexion | Oui | Oui | Oui | Oui |
| Se connecter | Oui | Oui | Oui | Oui |
| Consulter les propriétaires | Non | Oui | Oui | Oui |
| Ajouter un propriétaire | Non | Selon autorisation | Oui | Oui |
| Modifier un propriétaire | Non | Selon autorisation | Oui | Oui |
| Supprimer un propriétaire | Non | Non | Oui | Oui |
| Consulter les animaux | Non | Oui | Oui | Oui |
| Ajouter un animal | Non | Selon autorisation | Oui | Oui |
| Modifier un animal | Non | Selon autorisation | Oui | Oui |
| Supprimer un animal | Non | Non | Oui | Oui |
| Consulter les consultations | Non | Oui | Oui | Oui |
| Enregistrer une consultation | Non | Selon autorisation | Oui | Oui |
| Gérer les comptes utilisateurs | Non | Non | Non | Oui |
| Gérer les rôles | Non | Non | Non | Oui |
| Consulter le tableau de bord | Non | Selon autorisation | Oui | Oui |

**Remarque :** cette matrice constitue une proposition fonctionnelle. Les droits définitifs devront être vérifiés et appliqués dans les routes et les contrôleurs côté serveur.

---

# 4. Fonctionnalités attendues

## 4.1. Authentification

L'application doit permettre aux utilisateurs de :

- Créer un compte selon les autorisations définies.
- Se connecter avec une adresse e-mail et un mot de passe.
- Se déconnecter.
- Modifier leur mot de passe.
- Accéder uniquement aux fonctionnalités autorisées.

Les mots de passe ne doivent jamais être enregistrés en clair. L'application utilise des fonctions de hachage adaptées, comme `password_hash()` et de vérification comme `password_verify()` en PHP.

La gestion des sessions permet de conserver l'identité de l'utilisateur connecté.

**Source :** documentation PHP et recommandations OWASP sur le stockage des mots de passe.

## 4.2. Autorisation

Chaque utilisateur dispose d'un rôle déterminant les fonctionnalités auxquelles il peut accéder.

Les vérifications d'autorisation doivent être réalisées côté serveur, et pas uniquement en masquant les boutons dans l'interface.

L'application doit empêcher un utilisateur non autorisé d'accéder directement à une page ou d'exécuter une action protégée.

## 4.3. Gestion des propriétaires

La gestion des propriétaires constitue une fonctionnalité principale de l'application.

Elle doit permettre de :

- Afficher la liste des propriétaires.
- Ajouter un nouveau propriétaire.
- Consulter les informations détaillées d'un propriétaire.
- Modifier ses informations.
- Supprimer un propriétaire selon les règles de gestion.
- Consulter les animaux associés à un propriétaire.

Informations principales :

- Identifiant.
- Nom.
- Prénom.
- Téléphone.
- Adresse.
- Adresse e-mail, si disponible.
- Date de création de l'enregistrement.

## 4.4. Gestion des animaux

L'application doit permettre de gérer les animaux enregistrés dans la clinique.

Fonctionnalités :

- Afficher la liste des animaux.
- Ajouter un animal.
- Consulter sa fiche détaillée.
- Modifier ses informations.
- Supprimer un animal selon les règles de gestion.
- Associer un animal à un propriétaire.
- Consulter son historique de consultations.
- Afficher son image, si disponible.

Informations principales :

- Identifiant.
- Nom.
- Espèce.
- Race.
- Sexe.
- Date de naissance.
- Date de création.
- Propriétaire associé.
- Image de l'animal, si disponible.

## 4.5. Gestion des consultations

L'application doit permettre d'enregistrer et de suivre les consultations vétérinaires.

Fonctionnalités :

- Afficher la liste des consultations.
- Enregistrer une nouvelle consultation.
- Consulter les détails d'une consultation.
- Modifier les informations d'une consultation.
- Associer une consultation à un animal.
- Associer une consultation au vétérinaire responsable.
- Consulter l'historique médical d'un animal.

Informations principales :

- Identifiant.
- Animal concerné.
- Vétérinaire responsable.
- Date de consultation.
- Motif.
- Diagnostic.
- Traitement.
- Notes complémentaires.

## 4.6. Navigation

L'application doit proposer une navigation simple et cohérente.

Les principales pages sont :

- Connexion.
- Tableau de bord.
- Liste des propriétaires.
- Détail d'un propriétaire.
- Formulaire d'ajout et de modification d'un propriétaire.
- Liste des animaux.
- Fiche détaillée d'un animal.
- Formulaire d'ajout et de modification d'un animal.
- Liste des consultations.
- Formulaire de consultation.
- Profil utilisateur.

Chaque page doit disposer d'une adresse propre. Une page inexistante doit afficher un message adapté plutôt qu'une erreur technique.

## 4.7. Listes, recherche, tri et filtres

Les listes doivent être faciles à consulter et à exploiter.

Fonctionnalités attendues :

- Pagination des résultats.
- Recherche par nom ou par identifiant.
- Tri par ordre alphabétique ou par date.
- Filtrage par espèce.
- Filtrage par propriétaire.
- Filtrage des consultations par date ou par animal.

La pagination permet d'éviter d'afficher toutes les données simultanément.

## 4.8. Fiches détaillées

Chaque élément important doit posséder une fiche détaillée.

Exemples :

- Fiche propriétaire avec ses coordonnées et ses animaux.
- Fiche animal avec ses informations et son historique médical.
- Fiche consultation avec son diagnostic et son traitement.

Si l'identifiant demandé n'existe pas, l'application doit afficher une page ou un message indiquant que l'élément est introuvable.

## 4.9. Formulaires

Les formulaires doivent permettre la création et la modification des informations.

Ils doivent comporter :

- Des champs clairement identifiés.
- Des champs obligatoires.
- Une validation des données.
- Des messages d'erreur compréhensibles.
- Une protection contre les soumissions non autorisées.
- Une protection contre les doubles soumissions lorsque cela est nécessaire.

La validation doit être effectuée côté serveur, même si une validation côté navigateur est également proposée.

## 4.10. Suppression

L'application doit demander une confirmation avant toute suppression.

Deux méthodes sont envisagées :

- **Suppression logique :** l'enregistrement est conservé dans la base de données, mais marqué comme supprimé.
- **Suppression définitive :** l'enregistrement est réellement supprimé.

Les suppressions doivent respecter les relations entre propriétaires, animaux et consultations afin d'éviter la perte involontaire de données liées.

La suppression logique et la corbeille pourront être développées dans le niveau avancé.

## 4.11. Tableau de bord

Le tableau de bord doit présenter une vue générale de l'activité de la clinique.

Indicateurs envisagés :

- Nombre total de propriétaires.
- Nombre total d'animaux.
- Nombre de consultations.
- Nombre de consultations récentes.
- Répartition des animaux par espèce.
- Évolution du nombre de consultations.

Un graphique pourra représenter la répartition des animaux ou l'évolution des consultations.

## 4.12. Profil et paramètres

Chaque utilisateur doit pouvoir consulter et modifier certaines informations de son profil.

Fonctionnalités envisagées :

- Consulter son profil.
- Modifier son nom.
- Modifier son adresse e-mail.
- Modifier son mot de passe.
- Consulter son rôle.

Toute modification sensible, notamment celle du mot de passe, doit nécessiter les vérifications appropriées.

## 4.13. Retours à l'utilisateur

L'application doit informer l'utilisateur du résultat de ses actions.

Exemples :

- « Propriétaire ajouté avec succès. »
- « Animal modifié avec succès. »
- « Consultation enregistrée. »
- « Une erreur est survenue. »
- « Aucun résultat trouvé. »
- « Vous n'avez pas l'autorisation d'effectuer cette action. »

Les pages doivent également prévoir les états de chargement, les listes vides et les erreurs.

---

# 5. Modèle de données

## 5.1. Entités principales

Le système repose sur les entités suivantes :

| Entité | Rôle |
|---|---|
| Utilisateur | Stocker les informations des personnes qui utilisent l'application. |
| Propriétaire | Stocker les coordonnées des clients de la clinique. |
| Animal | Stocker les informations relatives aux animaux. |
| Consultation | Enregistrer les consultations vétérinaires. |

## 5.2. Relations entre les entités

Les relations principales sont :

- Un propriétaire peut posséder plusieurs animaux.
- Un animal appartient à un propriétaire.
- Un animal peut avoir plusieurs consultations.
- Une consultation concerne un seul animal.
- Un utilisateur peut être responsable de plusieurs consultations.
- Une consultation est enregistrée par un utilisateur.

Représentation simplifiée :

```text
UTILISATEUR
    |
    | 1
    |
    | N
CONSULTATION
    |
    | N
    |
    | 1
ANIMAL
    |
    | N
    |
    | 1
PROPRIETAIRE
```

## 5.3. Attributs principaux

| Entité | Attributs principaux |
|---|---|
| Utilisateur | id, nom, email, password, role, date_creation |
| Propriétaire | id, nom, prenom, telephone, adresse, email, date_creation |
| Animal | id, proprietaire_id, nom, espece, race, sexe, date_naissance, date_creation |
| Consultation | id, animal_id, utilisateur_id, date_consultation, motif, diagnostic, traitement, notes |

## 5.4. Contraintes

- Chaque entité possède un identifiant unique.
- L'adresse e-mail d'un utilisateur doit être unique.
- Un animal doit être associé à un propriétaire existant.
- Une consultation doit concerner un animal existant.
- Une consultation doit être associée à un utilisateur existant.
- Les champs obligatoires doivent être renseignés.
- Les relations entre les tables doivent être protégées par des clés étrangères.

Les contraintes de clés étrangères permettent de préserver la cohérence des relations entre les données.

**Source :** documentation officielle SQLite sur les clés étrangères.

---

# 6. Design de l'interface

## 6.1. Compréhension des utilisateurs

Les principaux utilisateurs de VetCare sont :

- Le personnel administratif.
- Les secrétaires.
- Les vétérinaires.
- Le gestionnaire de la clinique.
- L'administrateur.

L'interface doit être compréhensible même pour un utilisateur qui ne possède pas de connaissances techniques particulières.

## 6.2. Organisation de l'information

L'application doit proposer un menu principal donnant accès aux fonctionnalités autorisées.

Les rubriques principales sont :

- Tableau de bord.
- Propriétaires.
- Animaux.
- Consultations.
- Profil.
- Administration, selon le rôle.

## 6.3. Identité visuelle

L'identité visuelle doit rappeler l'univers vétérinaire et inspirer confiance.

La charte graphique doit définir :

- Les couleurs principales.
- Les couleurs secondaires.
- Les typographies.
- Les boutons.
- Les icônes.
- Les composants réutilisables.

## 6.4. Accessibilité et lisibilité

L'interface doit être lisible et utilisable sur différents écrans.

Le contraste des textes doit respecter les recommandations WCAG 2.2 : un rapport de contraste d'au moins 4,5:1 pour le texte courant et de 3:1 pour le grand texte, dans les cas prévus par le critère.

Les informations ne doivent pas être transmises uniquement par la couleur.

**Source :** W3C, Web Content Accessibility Guidelines (WCAG) 2.2.

## 6.5. Cohérence des composants

Les composants suivants doivent conserver une apparence cohérente :

- Boutons.
- Champs de formulaire.
- Tableaux.
- Cartes.
- Messages.
- Fenêtres de confirmation.
- Menus de navigation.

## 6.6. Prototypage et tests

Des maquettes doivent être réalisées avant la finalisation de l'interface.

Les tests doivent permettre de vérifier que les utilisateurs comprennent facilement comment :

- Ajouter un propriétaire.
- Enregistrer un animal.
- Effectuer une recherche.
- Enregistrer une consultation.
- Consulter l'historique d'un animal.

---

# 7. Niveaux de réalisation

Le projet est organisé en trois niveaux.

## Niveau 1 — Socle

Objectif : disposer d'une application fonctionnelle avec les fonctionnalités essentielles.

- Authentification.
- Déconnexion.
- Gestion des rôles.
- Protection des routes.
- Gestion des propriétaires : liste, détail, ajout, modification et suppression.
- Gestion des animaux : liste, détail, ajout, modification et suppression.
- Gestion des consultations : liste, création et consultation.

## Niveau 2 — Complet

Objectif : améliorer la gestion et l'exploitation des informations.

- Recherche des propriétaires.
- Recherche des animaux.
- Tri et filtres.
- Pagination.
- Formulaires complets avec validation.
- Tableau de bord.
- Profil utilisateur.
- Amélioration de la navigation.
- Amélioration du design.

## Niveau 3 — Avancé

Objectif : renforcer la sécurité et améliorer le suivi des opérations.

- Réinitialisation du mot de passe par e-mail.
- Suppression logique.
- Corbeille.
- Restauration des données supprimées.
- Journal des actions des utilisateurs.
- Historique des modifications.
- Amélioration des mécanismes de sécurité.

---

# 8. Livrables attendus

À la fin du projet, le binôme devra fournir :

| Livrable | Description |
|---|---|
| Dépôt Git | Code source versionné et partagé. |
| README | Présentation, installation et utilisation du projet. |
| Script SQL / migrations | Structure de la base de données. |
| Données de démonstration | Données permettant de tester l'application. |
| Maquettes | Présentation visuelle des principales interfaces. |
| Application fonctionnelle | Application web répondant aux besoins définis. |
| Tests | Vérification des fonctionnalités et des droits d'accès. |
| Note de recherche | Réponses aux pistes de recherche avec les sources consultées. |
| Documentation | Explication des choix techniques et du fonctionnement général. |

---

# 9. Scénario de démonstration

La démonstration finale devra présenter un parcours représentatif de l'utilisation de VetCare.

1. Présenter la page de connexion.
2. Se connecter avec un compte autorisé.
3. Présenter le tableau de bord.
4. Créer un nouveau propriétaire.
5. Ajouter un animal et l'associer au propriétaire.
6. Consulter la fiche détaillée de l'animal.
7. Enregistrer une consultation vétérinaire.
8. Consulter l'historique médical de l'animal.
9. Effectuer une recherche ou un filtrage.
10. Tenter une action interdite avec un compte ayant des droits limités.
11. Effectuer une suppression après confirmation.
12. Présenter les messages de succès et d'erreur.
13. Se déconnecter.

---

# 10. Points à préciser et limites

Certains éléments nécessitent encore une décision du binôme :

- La possibilité pour un visiteur de créer librement un compte ou uniquement sur invitation.
- Les droits exacts de l'utilisateur concernant la création et la modification des consultations.
- La possibilité de modifier une consultation déjà enregistrée.
- Les règles de suppression d'un propriétaire ayant des animaux associés.
- Le choix entre suppression logique et suppression définitive.
- La gestion des images des animaux : format, taille et stockage.
- La possibilité d'envoyer des notifications ou des rappels de consultation.
- La gestion éventuelle des paiements et des factures.
- La possibilité de sauvegarder et de restaurer la base de données.

Ces éléments seront étudiés et décidés en fonction du temps disponible et des besoins réels de la clinique.

---

# 11. Conclusion

VetCare a pour objectif de faciliter la gestion quotidienne d'une clinique vétérinaire en centralisant les informations relatives aux propriétaires, aux animaux et aux consultations.

Grâce à une gestion des rôles, une interface organisée et une base de données structurée, l'application vise à améliorer l'accès aux informations, la sécurité et le suivi médical des animaux.

Le projet sera réalisé progressivement en trois niveaux, afin de garantir d'abord le fonctionnement des fonctionnalités essentielles, puis d'intégrer les améliorations et les fonctionnalités avancées.