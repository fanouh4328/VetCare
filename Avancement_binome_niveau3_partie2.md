# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | Mihantsa19 |
| ETU 1 (numéro étudiant du membre 1) | 4252|
| Membre 2 (nom, prénom) |  Fanouh |
| ETU 2 (numéro étudiant du membre 2) | 4328 |
| Contexte choisi (gargote, papeterie, autre) | clinique veterinaire |
| Nom du projet | VetCare|
| Adresse du dépôt Git | https://github.com/fanouh4328/VetCare.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [ ] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | fini | 12/12/2026 |
| 2 | Alertes du tableau de bord | fini  | 14/12/2026|
| 3 | Préférences de l'utilisateur | fini  | 14/12/2026 |
| 4 | Gestion de la perte de connexion | fini | 14/12/2026 |
| 5 | Contrôle qualité final | en cours  | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] |11/12/2026 | ETU1 |
| Restauration d'un élément | [x] | 11/12/2026 | ETU1 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 13/12/2026 | ETU1 |
| Restauration et suppression définitive écrites dans le journal | [X] | 13/12/2026 | ETU2 |
| Règle appliquée aux données liées lors d'une restauration | [x] |12/12/2026|ETU1|

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Quand on restaure un propriétaire, ses animaux restent dans la corbeille. Il faut restaurer chaque animal séparément.
…

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non, nous ne vidons pas la corbeille automatiquement : l'administrateur choisit lui-même quand supprimer définitivement

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11/12/2026 | ETU1 |
| Alerte de commandes en retard | [ ] | … | … |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 14/12/2026 |ETU1|
| Lien de chaque alerte vers la liste filtrée correspondante | [X] | 14/12/2026 | les deux|
| Calcul des alertes réalisé côté base de données | [x] | 14/12/2026| … |
-
**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : chaque médicament a son propre seuil, et on peut le changer.

- Critère d'une commande en retard : …

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT nom, quantite, seuil_alerte
FROM medicaments
WHERE quantite <= seuil_alerte
  AND deleted_at IS NULL;
…
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 14/12/2026| les deux |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 14/12/2026 | EUT1 |
| Activation et désactivation des notifications | [x] | 14/12/2026 | les deux |
| Préférences enregistrées côté serveur | [x] | 14/12/2026 | ETU1 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 14/12/2026 | … |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Tableau Twig dans layout.twig (textes), 4 langues (fr, mg, en, es), langue conservée en base via preferences_utilisateur.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | … | … |
| Saisie du formulaire conservée après l'échec | [x] | … | … |
| Bouton pour réessayer | [x] | … | … |
| Détection de l'état en ligne ou hors ligne | [x] | … | … |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | … | … |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

…

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

…

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**


---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
