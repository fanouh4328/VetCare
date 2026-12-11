# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | mihantsa10 na mihantsa20 |
| ETU 1 (numéro étudiant du membre 1) | ETU 4252 |
| Membre 2 (nom, prénom) | fanouh4328 |
| ETU 2 (numéro étudiant du membre 2) | ETU 4328 |
| Contexte choisi (gargote, papeterie, autre) | Clinique Vétérinaire |
| Nom du projet | VetCare |
| Adresse du dépôt Git | https://github.com/fanouh4328/VetCare.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | fait | 08/12/2026|
| 4 | Cahier des charges lu et note de recherche commencée | en cours |  |
| 5 | Modèle de données et base SQLite | fait | … |
| 6 | Première entité de bout en bout (clients) | En cours | … |
| 7 | Authentification et rôles | en cours| … |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [ Terminé ] Contexte et nom du projet choisis
- [ termine ] Dépôt Git partagé créé, les deux membres y ont accès
- [ Terminé ] `.gitignore` en place (au minimum `vendor/`)
- [ fait ] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** fanouh4328: Verification et installation de l' environnement 
     Mihantsa19 : 

**Difficultés rencontrées :** Le git de mon binome a encore quelque petit probleme 

---

## Étape 2 : Environnement

- [ Terminé ] PHP installé (version : 8)
- [ Terminé ] Composer installé (version : …)
- [ Terminé ] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [ En cours ] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [ Terminé ] FlightPHP installé
- [ Terminé ] Une première route répond dans le navigateur
- [ Terminé ] Choix de départ : squelette 
- [ En cours ] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

…

---

## Étape 4 : Cahier des charges et note de recherche

- [ Treminé ] Cahier des charges lu par les deux membres
- [ Terminé ] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [ En cours ] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter la page d'accueil | Oui | Oui | Oui | Oui |
| Consulter les informations publiques | Oui | Oui | Oui | Oui |
| Se connecter | Oui | Oui | Oui | Oui |
| Consulter les clients | Non | Selon permissions | Oui | Oui |
| Ajouter un client | Non | Non | Oui | Oui |
| Modifier un client | Non | Non | Oui | Oui |
| Supprimer un client | Non | Non | Oui | Oui |
| Consulter les animaux | Non | Selon permissions | Oui | Oui |
| Gérer les animaux | Non | Non | Oui | Oui |
| Consulter les consultations | Non | Selon permissions | Oui | Oui |
| Gérer les consultations | Non | Non | Oui | Oui |
| Gérer les produits et services | Non | Non | Oui | Oui |
| Consulter les commandes et factures | Non | Selon permissions | Oui | Oui |
| Gérer les comptes utilisateurs | Non | Non | Non | Oui |
| Attribuer les rôles | Non | Non | Non | Oui |
| Configurer l'application | Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Fonctionnalités d'un logiciel vétérinaire | Un logiciel vétérinaire permet de regrouper au même endroit les informations sur les clients et leurs animaux. Il facilite aussi la gestion des rendez-vous, des consultations, des factures et des stocks. Avec VetCare, nous souhaitons intégrer les fonctionnalités les plus utiles pour simplifier le quotidien de la clinique. | [VetBis – Fonctionnalités](https://vetbis.com/en/features) |
| Gestion des rôles et des permissions | Chaque utilisateur possède des droits adaptés à son rôle et à ses responsabilités. Le visiteur peut consulter les pages accessibles à tous, tandis que le gestionnaire s'occupe des informations de la clinique. De son côté, l'administrateur gère les comptes et les paramètres de l'application. Cette organisation permet de mieux protéger les données. | [OWASP – Authorization](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) |
| Organisation des dossiers vétérinaires | Les informations concernant les clients et leurs animaux sont regroupées dans un même système. Chaque animal dispose de son propre dossier, avec son historique médical et ses consultations. Ainsi, la clinique peut retrouver rapidement les informations utiles et assurer un meilleur suivi des animaux.. | [BMC Veterinary Research – Dossiers patients électroniques](https://link.springer.com/article/10.1186/s12917-016-0861-y) |
| Prise de rendez-vous et gestion des consultations | Un système web permet de planifier les rendez-vous et de conserver les dossiers médicaux sous forme numérique. Il facilite le suivi des consultations et évite les difficultés liées aux réservations manuelles et aux documents papier. VetCare a pour objectif de rendre l'organisation de la clinique plus simple et plus efficace. | [Étude sur un système vétérinaire web](https://www.theseus.fi/handle/10024/926480) |

---

## Étape 5 : Modèle de données et base SQLite

- [ En cours ] Attributs, types, clés et contraintes définis pour chaque entité
- [ En cours ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [ En cours ] Fichier `schema.sql` écrit
- [ En cours ] Fichier `seed.sql` avec des données de démonstration
- [ En cours ] Base SQLite créée à partir des scripts
- [ En cours ] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

…

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [ ] | … | … |
| Pagination | [ ] | … | … |
| Détail | [ ] | … | … |
| Page 404 pour un identifiant inexistant | [ ] | … | … |
| Formulaire de création avec validation côté serveur | [ ] | … | … |
| Modification | [ ] | … | … |
| Suppression avec confirmation | [ ] | … | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | … |
| Connexion avec mot de passe haché | [ ] | … | … |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ A faire ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ A faire ] Messages de succès et d'erreur présents
- [ A faire ] État « liste vide » présent
- [ A faire ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ Terminé ] Dépôt Git propre, avec un historique de commits lisible
- [ Terminé ] `README` expliquant comment installer et lancer le projet
- [ En cours ] Base SQLite créée par script
- [ En cours ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | 3h | Environnement du projet | conception | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| ETU 4328 | … |
| ETU 4252 | … |

---

## Bilan du binôme

**Points réussis :** Creation du projet , environnemnt fait , Readme en cours 

**Difficultés principales du projet :** Git de mon binome a encore des petits difficultés

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
