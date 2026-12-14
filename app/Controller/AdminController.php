<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Journal;
use App\Utils\VerificationEmail;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Partie Administration : comptes utilisateurs, rôles et journal des actions.
 *
 * Chaque action vérifie le rôle côté serveur, en plus du middleware.
 */
class AdminController
{
    private const COMPTES_PAR_PAGE = 15;
    private const JOURNAL_PAR_PAGE = 20;

    /** @var list<string> */
    private const ROLES = ['utilisateur', 'gestionnaire', 'administrateur'];

    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    /**
     * Liste des comptes, avec recherche, filtre par rôle et pagination.
     */
    public function comptes(): void
    {
        if (!$this->refuserSiNonAdministrateur()) {
            return;
        }

        $request = $this->app->request();

        $page = max(1, (int) ($request->query->page ?? 1));
        $recherche = trim((string) ($request->query->recherche ?? ''));
        $filtre = $this->normaliserRole((string) ($request->query->filtre ?? 'tous'));
        $tri = (string) ($request->query->tri ?? 'recent');

        $ordres = [
            'recent' => 'date_creation DESC, id DESC',
            'nom_asc' => 'nom ASC, prenom ASC',
            'nom_desc' => 'nom DESC, prenom DESC',
        ];

        if (!array_key_exists($tri, $ordres)) {
            $tri = 'recent';
        }

        $source = 'SELECT id, nom, prenom, email, role, date_creation,'
            . ' CASE LOWER(role)'
            . " WHEN 'veterinaire' THEN 'gestionnaire'"
            . " WHEN 'admin' THEN 'administrateur'"
            . ' ELSE LOWER(role) END AS role_normalise'
            . ' FROM utilisateurs';

        $conditions = [];
        $parametres = [];

        if ($filtre !== 'tous') {
            $conditions[] = 'role_normalise = ?';
            $parametres[] = $filtre;
        }

        if ($recherche !== '') {
            $conditions[] = '(nom LIKE ? OR prenom LIKE ? OR email LIKE ?)';
            $motif = '%' . $recherche . '%';
            $parametres[] = $motif;
            $parametres[] = $motif;
            $parametres[] = $motif;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $ligneTotal = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM (' . $source . ') AS u' . $where,
            $parametres
        );

        $total = (int) ($ligneTotal['total'] ?? 0);
        $totalPages = (int) ceil($total / self::COMPTES_PAR_PAGE);

        if ($totalPages > 0 && $page > $totalPages) {
            $page = $totalPages;
        }

        $debut = ($page - 1) * self::COMPTES_PAR_PAGE;

        $comptes = $this->db->fetchAll(
            'SELECT * FROM (' . $source . ') AS u' . $where
            . ' ORDER BY ' . $ordres[$tri]
            . ' LIMIT ? OFFSET ?',
            array_merge($parametres, [self::COMPTES_PAR_PAGE, $debut])
        );

        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('csrf_token', $csrfToken);

        $this->app->render('admin/comptes', [
            'comptes' => $comptes,
            'csrfToken' => $csrfToken,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'recherche' => $recherche,
            'filtre' => $filtre,
            'tri' => $tri,
            'utilisateurId' => $this->utilisateurId(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Formulaire de création d'un compte.
     */
    public function createCompte(): void
    {
        if (!$this->refuserSiNonAdministrateur()) {
            return;
        }

        $this->renderFormulaire('admin/compte_create', [
            'nom' => '',
            'prenom' => '',
            'email' => '',
            'role' => 'gestionnaire',
        ], []);
    }

    /**
     * Enregistre un nouveau compte.
     */
    public function storeCompte(): void
    {
        if (!$this->refuserSiNonAdministrateur()) {
            return;
        }

        $data = $this->app->request()->data->getData();

        if (!$this->csrfValide($data['csrf_token'] ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $valeurs = $this->valeursCompte($data);
        $erreurs = $this->validerChamps($valeurs);
        $erreurs += $this->validerMotDePasse($data);

        if ($erreurs !== []) {
            $this->renderFormulaire('admin/compte_create', $valeurs, $erreurs);
            return;
        }

        $this->db->runQuery(
            'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, date_creation)'
            . ' VALUES (?, ?, ?, ?, ?, ?)',
            [
                $valeurs['nom'],
                $valeurs['prenom'],
                $valeurs['email'],
                password_hash(trim((string) $data['mot_de_passe']), PASSWORD_DEFAULT),
                $valeurs['role'],
                date('Y-m-d H:i:s'),
            ]
        );

        $nouvelId = (int) $this->db->lastInsertId();

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_COMPTE_CREATION,
            'utilisateur',
            $nouvelId,
            'Compte : ' . $valeurs['email'] . ' (' . $valeurs['role'] . ')'
        );

        // L'administrateur crée le compte : la personne doit confirmer son adresse.
        VerificationEmail::demander(
            $this->db,
            $this->app->request()->getBaseUrl(),
            $nouvelId,
            $valeurs['email'],
            $this->utilisateurId()
        );

        $this->setFlash('success', 'Compte créé avec succès.');

        $this->app->redirect('/admin/comptes');
    }

    /**
     * Formulaire de modification d'un compte.
     */
    public function editCompte(string $id): void
    {
        if (!$this->refuserSiNonAdministrateur()) {
            return;
        }

        $compte = $this->trouverCompte($id);

        if ($compte === null) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }

        $this->renderFormulaire('admin/compte_edit', $this->valeursDepuisCompte($compte), [], $compte);
    }

    /**
     * Modifie un compte : informations, rôle, et mot de passe si demandé.
     */
    public function updateCompte(string $id): void
    {
        if (!$this->refuserSiNonAdministrateur()) {
            return;
        }

        $data = $this->app->request()->data->getData();

        if (!$this->csrfValide($data['csrf_token'] ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $compte = $this->trouverCompte($id);

        if ($compte === null) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }

        $valeurs = $this->valeursCompte($data);
        $erreurs = $this->validerChamps($valeurs, (int) $id);

        $roleActuel = $this->normaliserRole((string) $compte['role']);

        if ((int) $id === $this->utilisateurId() && $valeurs['role'] !== $roleActuel) {
            $erreurs['role'] = 'Vous ne pouvez pas changer votre propre rôle.';
        }

        if ($roleActuel === 'administrateur' && $valeurs['role'] !== 'administrateur' && $this->compterAdmins() <= 1) {
            $erreurs['role'] = 'Impossible : c\'est le dernier administrateur.';
        }

        $nouveauMotDePasse = trim((string) ($data['nouveau_mot_de_passe'] ?? ''));

        if ($nouveauMotDePasse !== '') {
            $erreurs += $this->validerNouveauMotDePasse($data);
        }

        if ($erreurs !== []) {
            $this->renderFormulaire('admin/compte_edit', $valeurs, $erreurs, $compte);
            return;
        }

        $this->db->runQuery(
            'UPDATE utilisateurs SET nom = ?, prenom = ?, email = ?, role = ? WHERE id = ?',
            [$valeurs['nom'], $valeurs['prenom'], $valeurs['email'], $valeurs['role'], $id]
        );

        $details = 'Compte : ' . $valeurs['email'];

        if ($roleActuel !== $valeurs['role']) {
            $details .= ' (rôle ' . $roleActuel . ' → ' . $valeurs['role'] . ')';
        }

        if ($nouveauMotDePasse !== '') {
            $this->db->runQuery(
                'UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?',
                [password_hash($nouveauMotDePasse, PASSWORD_DEFAULT), $id]
            );

            $details .= ' - mot de passe réinitialisé';
        }

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_COMPTE_MODIFICATION,
            'utilisateur',
            (int) $id,
            $details
        );

        $this->setFlash('success', 'Compte modifié avec succès.');

        $this->app->redirect('/admin/comptes');
    }

    /**
     * Supprime définitivement un compte.
     */
    public function deleteCompte(string $id): void
    {
        if (!$this->refuserSiNonAdministrateur()) {
            return;
        }

        $data = $this->app->request()->data->getData();

        if (!$this->csrfValide($data['csrf_token'] ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $compte = $this->trouverCompte($id);

        if ($compte === null) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }

        if ((int) $id === $this->utilisateurId()) {
            $this->app->halt(409, 'Vous ne pouvez pas supprimer votre propre compte.');
            return;
        }

        if (
            $this->normaliserRole((string) $compte['role']) === 'administrateur'
            && $this->compterAdmins() <= 1
        ) {
            $this->app->halt(409, 'Impossible : c\'est le dernier administrateur.');
            return;
        }

        $consultations = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM consultations WHERE utilisateur_id = ?',
            [$id]
        );

        if ((int) ($consultations['total'] ?? 0) > 0) {
            $this->app->halt(
                409,
                'Ce compte a des consultations. Désactivez-le ou changez son rôle avant de le supprimer.'
            );
            return;
        }

        $mouvements = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM mouvements_stock WHERE utilisateur_id = ?',
            [$id]
        );

        if ((int) ($mouvements['total'] ?? 0) > 0) {
            $this->app->halt(
                409,
                'Ce compte a des mouvements de stock. Changez son rôle avant de le supprimer.'
            );
            return;
        }

        $email = (string) $compte['email'];

        $this->db->runQuery('DELETE FROM utilisateurs WHERE id = ?', [$id]);

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_COMPTE_SUPPRESSION,
            'utilisateur',
            (int) $id,
            'Compte : ' . $email
        );

        $this->setFlash('success', 'Compte supprimé.');

        $this->app->redirect('/admin/comptes');
    }

    /**
     * Journal des actions, en lecture seule.
     */
    public function journal(): void
    {
        if (!$this->refuserSiNonAdministrateur()) {
            return;
        }

        $request = $this->app->request();

        $page = max(1, (int) ($request->query->page ?? 1));
        $utilisateur = (int) ($request->query->utilisateur ?? 0);
        $module = (string) ($request->query->module ?? 'tous');
        $action = trim((string) ($request->query->action ?? ''));
        $du = trim((string) ($request->query->du ?? ''));
        $au = trim((string) ($request->query->au ?? ''));

        // Deux sources d'activité : le journal des actions et les mouvements
        // de stock. La seconde est transformée en lignes de même forme.
        $source = '(SELECT j.date_action AS date_evenement, j.utilisateur_id AS utilisateur_id,'
            . ' j.action AS action, j.entite AS entite, j.entite_id AS entite_id,'
            . " j.details AS details, 'journal' AS origine"
            . ' FROM journal_actions j'
            . ' UNION ALL'
            . ' SELECT m.date_mouvement, m.utilisateur_id,'
            . " CASE m.type WHEN 'entree' THEN 'entree_stock' ELSE 'sortie_stock' END,"
            . " 'medicament', m.medicament_id,"
            . " 'Quantité : ' || m.quantite || ' — ' || COALESCE(md.nom, 'Médicament supprimé'),"
            . " 'stock'"
            . ' FROM mouvements_stock m'
            . ' LEFT JOIN medicaments md ON md.id = m.medicament_id) AS e';

        // Onglets par module : chacun cadre le journal sur un domaine.
        $modules = [
            'tous' => null,
            'proprietaires' => 'proprietaire',
            'animaux' => 'animal',
            'consultations' => 'consultation',
            'medicaments' => 'medicament',
            'comptes' => 'utilisateur',
        ];

        if (!array_key_exists($module, $modules) && $module !== 'connexions') {
            $module = 'tous';
        }

        $conditions = [];
        $parametres = [];

        if ($utilisateur > 0) {
            $conditions[] = 'e.utilisateur_id = ?';
            $parametres[] = $utilisateur;
        }

        if ($module === 'connexions') {
            $conditions[] = 'e.action IN (?, ?, ?)';
            $parametres[] = Journal::ACTION_CONNEXION;
            $parametres[] = Journal::ACTION_CONNEXION_ECHEC;
            $parametres[] = Journal::ACTION_DECONNEXION;
        } elseif (isset($modules[$module])) {
            $conditions[] = 'e.entite = ?';
            $parametres[] = $modules[$module];
        }

        if ($action !== '') {
            $conditions[] = 'e.action LIKE ?';
            $parametres[] = '%' . $action . '%';
        }

        if ($du !== '') {
            $conditions[] = 'e.date_evenement >= ?';
            $parametres[] = $du . ' 00:00:00';
        }

        if ($au !== '') {
            $conditions[] = 'e.date_evenement <= ?';
            $parametres[] = $au . ' 23:59:59';
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $ligneTotal = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM ' . $source . $where,
            $parametres
        );

        $total = (int) ($ligneTotal['total'] ?? 0);
        $totalPages = (int) ceil($total / self::JOURNAL_PAR_PAGE);

        if ($totalPages > 0 && $page > $totalPages) {
            $page = $totalPages;
        }

        $debut = ($page - 1) * self::JOURNAL_PAR_PAGE;

        $lignes = $this->db->fetchAll(
            'SELECT e.*, u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom'
            . ' FROM ' . $source
            . ' LEFT JOIN utilisateurs u ON u.id = e.utilisateur_id'
            . $where
            . ' ORDER BY e.date_evenement DESC, e.entite_id DESC'
            . ' LIMIT ? OFFSET ?',
            array_merge($parametres, [self::JOURNAL_PAR_PAGE, $debut])
        );

        $this->app->render('admin/journal', [
            'lignes' => $lignes,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'utilisateur' => $utilisateur,
            'module' => $module,
            'action' => $action,
            'du' => $du,
            'au' => $au,
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Rôles disponibles, avec le nombre de comptes et leurs droits.
     */
    public function roles(): void
    {
        if (!$this->refuserSiNonAdministrateur()) {
            return;
        }

        $roles = [
            [
                'role' => 'utilisateur',
                'libelle' => 'Utilisateur',
                'description' => 'Employé en lecture seule. Aucun compte en V1.',
                'total' => $this->compterRole('utilisateur'),
            ],
            [
                'role' => 'gestionnaire',
                'libelle' => 'Gestionnaire',
                'description' => 'Gère les propriétaires, les animaux, les consultations et le stock.',
                'total' => $this->compterRole('gestionnaire'),
            ],
            [
                'role' => 'administrateur',
                'libelle' => 'Administrateur',
                'description' => 'Gère les comptes, les rôles, le journal et les suppressions définitives.',
                'total' => $this->compterRole('administrateur'),
            ],
        ];

        $this->app->render('admin/roles', [
            'roles' => $roles,
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @param array<string, string> $valeurs
     * @param array<string, string> $erreurs
     * @param array<string, mixed>|null $compte
     */
    private function renderFormulaire(
        string $modele,
        array $valeurs,
        array $erreurs,
        ?array $compte = null
    ): void {
        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('csrf_token', $csrfToken);

        $this->app->render($modele, [
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'compte' => $compte,
            'csrfToken' => $csrfToken,
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function valeursCompte(array $data): array
    {
        $role = $this->normaliserRole(trim((string) ($data['role'] ?? '')));

        if (!in_array($role, self::ROLES, true)) {
            $role = '';
        }

        return [
            'nom' => trim((string) ($data['nom'] ?? '')),
            'prenom' => trim((string) ($data['prenom'] ?? '')),
            'email' => trim((string) ($data['email'] ?? '')),
            'role' => $role,
        ];
    }

    /**
     * @param array<string, mixed> $compte
     * @return array<string, string>
     */
    private function valeursDepuisCompte(array $compte): array
    {
        return [
            'nom' => (string) ($compte['nom'] ?? ''),
            'prenom' => (string) ($compte['prenom'] ?? ''),
            'email' => (string) ($compte['email'] ?? ''),
            'role' => $this->normaliserRole((string) ($compte['role'] ?? '')),
        ];
    }

    /**
     * @param array<string, string> $valeurs
     * @return array<string, string>
     */
    private function validerChamps(array $valeurs, ?int $compteId = null): array
    {
        $erreurs = [];

        if ($valeurs['nom'] === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }

        if ($valeurs['prenom'] === '') {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        }

        if ($valeurs['email'] === '') {
            $erreurs['email'] = 'L\'adresse e-mail est obligatoire.';
        } elseif (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'L\'adresse e-mail n\'est pas valide.';
        } elseif ($this->emailDejaUtilise($valeurs['email'], $compteId)) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if (!in_array($valeurs['role'], self::ROLES, true)) {
            $erreurs['role'] = 'Choisissez un rôle valide.';
        }

        return $erreurs;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function validerMotDePasse(array $data): array
    {
        $erreurs = [];

        $motDePasse = trim((string) ($data['mot_de_passe'] ?? ''));
        $confirmation = trim((string) ($data['confirmation_mot_de_passe'] ?? ''));

        if ($motDePasse === '') {
            $erreurs['mot_de_passe'] = 'Le mot de passe est obligatoire.';
        } elseif (strlen($motDePasse) < 8) {
            $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($motDePasse !== $confirmation) {
            $erreurs['confirmation_mot_de_passe'] = 'Les deux mots de passe ne correspondent pas.';
        }

        return $erreurs;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    private function validerNouveauMotDePasse(array $data): array
    {
        $erreurs = [];

        $motDePasse = trim((string) ($data['nouveau_mot_de_passe'] ?? ''));
        $confirmation = trim((string) ($data['confirmation_mot_de_passe'] ?? ''));

        if (strlen($motDePasse) < 8) {
            $erreurs['nouveau_mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($motDePasse !== $confirmation) {
            $erreurs['confirmation_mot_de_passe'] = 'Les deux mots de passe ne correspondent pas.';
        }

        return $erreurs;
    }

    private function emailDejaUtilise(string $email, ?int $compteId): bool
    {
        $ligne = $this->db->fetchRow(
            'SELECT id FROM utilisateurs WHERE LOWER(email) = LOWER(?) AND id != ?',
            [$email, $compteId ?? 0]
        );

        return $ligne !== null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function trouverCompte(string $id): ?array
    {
        $ligne = $this->db->fetchRow(
            'SELECT id, nom, prenom, email, role, date_creation FROM utilisateurs WHERE id = ?',
            [$id]
        );

        if ($ligne === null) {
            return null;
        }

        return $ligne->getData();
    }

    private function compterAdmins(): int
    {
        return $this->compterRole('administrateur');
    }

    private function compterRole(string $role): int
    {
        $rolesSql = [
            'utilisateur' => ['utilisateur'],
            'gestionnaire' => ['gestionnaire', 'veterinaire'],
            'administrateur' => ['administrateur', 'admin'],
        ];

        $valeurs = $rolesSql[$role] ?? [$role];

        $placeholders = implode(', ', array_fill(0, count($valeurs), '?'));

        $ligne = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM utilisateurs WHERE LOWER(role) IN (' . $placeholders . ')',
            $valeurs
        );

        return (int) ($ligne['total'] ?? 0);
    }

    private function normaliserRole(string $role): string
    {
        $role = strtolower(trim($role));

        $correspondances = [
            'veterinaire' => 'gestionnaire',
            'admin' => 'administrateur',
        ];

        return $correspondances[$role] ?? $role;
    }

    private function csrfValide(mixed $token): bool
    {
        $sessionToken = $this->session->get('csrf_token');

        if (!is_string($token) || $token === '' || !is_string($sessionToken) || $sessionToken === '') {
            return false;
        }

        return hash_equals($sessionToken, $token);
    }

    private function refuserSiNonAdministrateur(): bool
    {
        if ($this->estAdministrateur()) {
            return true;
        }

        $this->app->halt(403, 'Accès réservé à l\'administrateur.');

        return false;
    }

    private function estAdministrateur(): bool
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['role'])) {
            return false;
        }

        return $this->normaliserRole((string) $utilisateur['role']) === 'administrateur';
    }

    private function utilisateurId(): int
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['id'])) {
            return 0;
        }

        return (int) $utilisateur['id'];
    }

    private function setFlash(string $type, string $message): void
    {
        $this->session->set('flash_type', $type);
        $this->session->set('flash_message', $message);
    }

    /**
     * @return array{type: string, message: string}|null
     */
    private function consumeFlash(): ?array
    {
        $message = $this->session->get('flash_message');

        if (!is_string($message) || $message === '') {
            return null;
        }

        $type = $this->session->get('flash_type');

        $this->session->delete('flash_message');
        $this->session->delete('flash_type');

        return [
            'type' => is_string($type) && $type !== '' ? $type : 'success',
            'message' => $message,
        ];
    }
}
