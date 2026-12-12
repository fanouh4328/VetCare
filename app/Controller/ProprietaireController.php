<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Proprietaire;
use App\Utils\Journal;
use App\Utils\PhotoStorage;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\net\UploadedFile;
use flight\Session;
use flight\util\Collection;


class ProprietaireController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session
    ) {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }


    public function index(): void
    {
        $request = $this->app->request();

        $parPage = 5;
        $page = max(1, (int) ($request->query->page ?? 1));
        $recherche = trim((string) ($request->query->recherche ?? ''));
        $tri = (string) ($request->query->tri ?? 'recent');

        $ordres = [
            'nom_asc' => 'nom ASC, prenom ASC',
            'nom_desc' => 'nom DESC, prenom DESC',
            'recent' => 'date_creation DESC, id DESC',
            'ancien' => 'date_creation ASC, id ASC',
        ];

        if (!array_key_exists($tri, $ordres)) {
            $tri = 'recent';
        }

        $ordreSql = $ordres[$tri];

        $filtre = $this->normaliserFiltre((string) ($request->query->filtre ?? 'tous'));

        [$where, $parametres] = $this->conditionsFiltre($recherche, $filtre);

        $resultat = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM proprietaires' . $where,
            $parametres
        );

        $total = (int) ($resultat['total'] ?? 0);
        $totalPages = (int) ceil($total / $parPage);

        if ($totalPages > 0 && $page > $totalPages) {
            $page = $totalPages;
        }

        $debut = ($page - 1) * $parPage;

        $proprietaires = $this->db->fetchAll(
            'SELECT * FROM proprietaires' . $where . '
            ORDER BY ' . $ordreSql . '
            LIMIT ? OFFSET ?',
            array_merge($parametres, [$parPage, $debut])
        );

        $csrfToken = bin2hex(random_bytes(32));
        $this->session->set('csrf_token', $csrfToken);

        $this->app->render('proprietaires/index', [
            'proprietaires' => $proprietaires,
            'csrfToken' => $csrfToken,
            'page' => $page,
            'totalPages' => $totalPages,
            'recherche' => $recherche,
            'tri' => $tri,
            'filtre' => $filtre,
            'total' => $total,
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Exporte la liste des propriétaires en CSV (filtres de la liste appliqués).
     */
    public function export(): void
    {
        $request = $this->app->request();

        $recherche = trim((string) ($request->query->recherche ?? ''));
        $filtre = $this->normaliserFiltre((string) ($request->query->filtre ?? 'tous'));

        [$where, $parametres] = $this->conditionsFiltre($recherche, $filtre);

        $proprietaires = $this->db->fetchAll(
            'SELECT nom, prenom, telephone, email, adresse, date_creation
             FROM proprietaires' . $where . '
             ORDER BY nom ASC, prenom ASC, id ASC',
            $parametres
        );

        $flux = fopen('php://temp', 'r+');

        if ($flux === false) {
            $this->app->halt(500, 'Export impossible.');
            return;
        }

        fputcsv($flux, ['nom', 'prenom', 'telephone', 'email', 'adresse', 'date_creation']);

        foreach ($proprietaires as $ligne) {
            fputcsv($flux, [
                (string) ($ligne['nom'] ?? ''),
                (string) ($ligne['prenom'] ?? ''),
                (string) ($ligne['telephone'] ?? ''),
                (string) ($ligne['email'] ?? ''),
                (string) ($ligne['adresse'] ?? ''),
                (string) ($ligne['date_creation'] ?? ''),
            ]);
        }

        rewind($flux);
        $contenu = stream_get_contents($flux);
        fclose($flux);

        if ($contenu === false) {
            $this->app->halt(500, 'Export impossible.');
            return;
        }

        $response = $this->app->response();
        $response->header('Content-Type', 'text/csv; charset=UTF-8');
        $response->header('Content-Disposition', 'attachment; filename="proprietaires.csv"');
        $response->header('Cache-Control', 'no-store');

        // BOM UTF-8 : Excel affiche correctement les accents.
        $response->write("\xEF\xBB\xBF" . $contenu);
    }

    private function normaliserFiltre(string $filtre): string
    {
        $filtresAutorises = [
            'tous',
            'avec_telephone',
            'sans_telephone',
            'avec_email',
            'sans_email',
        ];

        return in_array($filtre, $filtresAutorises, true) ? $filtre : 'tous';
    }

    /**
     * @return array{0: string, 1: list<string>}
     */
    private function conditionsFiltre(string $recherche, string $filtre): array
    {
        // Les propriétaires de la corbeille restent hors de la liste et de l'export.
        $conditions = ['deleted_at IS NULL'];
        $parametres = [];

        if ($recherche !== '') {
            $conditions[] = '(nom LIKE ? OR prenom LIKE ? OR telephone LIKE ? OR email LIKE ?)';
            $motCle = '%' . $recherche . '%';
            $parametres = [$motCle, $motCle, $motCle, $motCle];
        }

        if ($filtre === 'avec_telephone') {
            $conditions[] = "telephone IS NOT NULL AND TRIM(telephone) != ''";
        } elseif ($filtre === 'sans_telephone') {
            $conditions[] = "(telephone IS NULL OR TRIM(telephone) = '')";
        } elseif ($filtre === 'avec_email') {
            $conditions[] = "email IS NOT NULL AND TRIM(email) != ''";
        } elseif ($filtre === 'sans_email') {
            $conditions[] = "(email IS NULL OR TRIM(email) = '')";
        }

        $where = ' WHERE ' . implode(' AND ', $conditions);

        return [$where, $parametres];
    }

    public function show(string $id): void
{
    $proprietaire = $this->trouverActif($id);

    if ($proprietaire === null) {
        $this->app->halt(404, 'Propriétaire introuvable.');
        return;
    }

    $animaux = $this->db->fetchAll(
        'SELECT id, nom, espece, race, photo
         FROM animaux
         WHERE proprietaire_id = ? AND deleted_at IS NULL
         ORDER BY nom ASC, id ASC',
        [$id]
    );

    $csrfToken = bin2hex(random_bytes(32));
    $this->session->set('csrf_token', $csrfToken);

    $this->app->render('proprietaires/show', [
        'proprietaire' => $proprietaire,
        'id' => $id,
        'values' => $this->valuesFromProprietaire($proprietaire),
        'animaux' => $animaux,
        'csrfToken' => $csrfToken,
        'flash' => $this->consumeFlash(),
    ]);
}

    public function edit(string $id): void
{
    $proprietaire = $this->trouverActif($id);

    if ($proprietaire === null) {
        $this->app->halt(404, 'Propriétaire introuvable.');
        return;
    }

    $csrfToken = bin2hex(random_bytes(32));
    $this->session->set('csrf_token', $csrfToken);

    $this->app->render('proprietaires/edit', [
        'proprietaire' => $proprietaire,
        'values' => $this->valuesFromProprietaire($proprietaire),
        'errors' => [],
        'csrfToken' => $csrfToken,
        'flash' => $this->consumeFlash(),
    ]);
}
    public function create(): void
    {
        $csrfToken = bin2hex(random_bytes(32));

        $this->session->set('csrf_token', $csrfToken);

        $this->app->render('proprietaires/create', [
            'values' => [
                'nom' => '',
                'prenom' => '',
                'telephone' => '',
                'email' => '',
                'adresse' => '',
                'photo' => '',
            ],
            'errors' => [],
            'csrfToken' => $csrfToken,
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function store(): void
    {
        $request = $this->app->request();
        $data = $request->data;

        // Vérification CSRF
        $csrfToken = $data->csrf_token ?? null;
        $sessionToken = $this->session->get('csrf_token');

        if (
            !$csrfToken ||
            !$sessionToken ||
            !hash_equals($sessionToken, $csrfToken)
        ) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        // Validation des champs
        $values = $this->valuesFromRequest($data);
        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm('proprietaires/create', $values, $errors);
            return;
        }

        // Photo de profil du propriétaire
        [$cheminPhoto, $erreurPhoto] = PhotoStorage::enregistrer(
            $this->photoEnvoyee($request),
            'proprietaires'
        );

        if ($erreurPhoto !== null) {
            $errors['photo'] = $erreurPhoto;
            $this->renderForm('proprietaires/create', $values, $errors);
            return;
        }

        // Création du propriétaire
        $proprietaire = new Proprietaire($this->db);

        $proprietaire->nom = $values['nom'];
        $proprietaire->prenom = $values['prenom'];
        $proprietaire->telephone = $values['telephone'] !== '' ? $values['telephone'] : null;
        $proprietaire->email = $values['email'] !== '' ? $values['email'] : null;
        $proprietaire->adresse = $values['adresse'] !== '' ? $values['adresse'] : null;

        if ($cheminPhoto !== null) {
            $proprietaire->photo = $cheminPhoto;
        }

        // Enregistrement
        $proprietaire->save();

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_CREATION,
            'proprietaire',
            (int) $proprietaire->id,
            $this->detailsProprietaire($values)
        );

        $this->setFlash('success', 'Propriétaire ajouté avec succès.');

        $this->app->redirect('/proprietaires');
    }

    public function update(string $id): void
{
    $request = $this->app->request();
    $data = $request->data;

    // Vérification CSRF
    $csrfToken = $data->csrf_token ?? null;
    $sessionToken = $this->session->get('csrf_token');

    if (
        !$csrfToken ||
        !$sessionToken ||
        !hash_equals($sessionToken, $csrfToken)
    ) {
        $this->app->halt(403, 'Requête invalide.');
        return;
    }

    // Recherche du propriétaire
    $proprietaire = $this->trouverActif($id);

    if ($proprietaire === null) {
        $this->app->halt(404, 'Propriétaire introuvable.');
        return;
    }

    // Validation des champs
    $values = $this->valuesFromRequest($data);
    $errors = $this->validate($values);

    if ($errors !== []) {
        $this->renderForm('proprietaires/edit', $values, $errors, $proprietaire);
        return;
    }

    // Photo de profil : nouvelle image ou conservation de l'ancienne
    [$cheminPhoto, $erreurPhoto] = PhotoStorage::enregistrer(
        $this->photoEnvoyee($request),
        'proprietaires'
    );

    if ($erreurPhoto !== null) {
        $errors['photo'] = $erreurPhoto;
        $this->renderForm('proprietaires/edit', $values, $errors, $proprietaire);
        return;
    }

    // Champs réellement modifiés, pour le journal
    $modifications = [];

    if ((string) $proprietaire->nom !== $values['nom']) {
        $modifications[] = 'nom';
    }

    if ((string) $proprietaire->prenom !== $values['prenom']) {
        $modifications[] = 'prénom';
    }

    if ((string) $proprietaire->telephone !== $values['telephone']) {
        $modifications[] = 'téléphone';
    }

    if ((string) $proprietaire->email !== $values['email']) {
        $modifications[] = 'e-mail';
    }

    if ((string) $proprietaire->adresse !== $values['adresse']) {
        $modifications[] = 'adresse';
    }

    if ($cheminPhoto !== null) {
        $modifications[] = 'photo';
    }

    // Modification des informations
    $proprietaire->nom = $values['nom'];
    $proprietaire->prenom = $values['prenom'];
    $proprietaire->telephone = $values['telephone'] !== '' ? $values['telephone'] : null;
    $proprietaire->email = $values['email'] !== '' ? $values['email'] : null;
    $proprietaire->adresse = $values['adresse'] !== '' ? $values['adresse'] : null;

    if ($cheminPhoto !== null) {
        $anciennePhoto = $proprietaire->photo;

        if (is_string($anciennePhoto)) {
            PhotoStorage::supprimer($anciennePhoto);
        }

        $proprietaire->photo = $cheminPhoto;
    }

    // Enregistrement
    $proprietaire->save();

    $details = $this->detailsProprietaire($values);

    if ($modifications !== []) {
        $details .= ' — champs modifiés : ' . implode(', ', $modifications);
    }

    Journal::noter(
        $this->db,
        $this->utilisateurId(),
        Journal::ACTION_MODIFICATION,
        'proprietaire',
        (int) $id,
        $details
    );

    $this->setFlash('success', 'Propriétaire modifié avec succès.');

    $this->app->redirect('/proprietaires');
}

/**
 * Détails lisibles pour le journal : nom complet, téléphone, e-mail.
 *
 * @param array<string, string> $values
 */
private function detailsProprietaire(array $values): string
{
    $details = 'Propriétaire : ' . trim($values['prenom'] . ' ' . $values['nom']);

    if ($values['telephone'] !== '') {
        $details .= ' — tél. ' . $values['telephone'];
    }

    if ($values['email'] !== '') {
        $details .= ' — ' . $values['email'];
    }

    if ($values['adresse'] !== '') {
        $details .= ' — ' . $values['adresse'];
    }

    return $details;
}

/**
 * @param array{nom: string, prenom: string, telephone: string, email: string, adresse: string, photo: string} $values
 * @return array<string, string>
 */
private function validate(array $values): array
{
    $errors = [];

    if ($values['nom'] === '') {
        $errors['nom'] = 'Le nom est obligatoire.';
    }

    if ($values['prenom'] === '') {
        $errors['prenom'] = 'Le prénom est obligatoire.';
    }

    if (
        $values['email'] !== ''
        && filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false
    ) {
        $errors['email'] = 'Adresse email invalide.';
    }

    if (
        $values['telephone'] !== ''
        && preg_match('/^\+?[0-9 .()\-]{6,20}$/', $values['telephone']) !== 1
    ) {
        $errors['telephone'] = 'Numéro de téléphone invalide.';
    }

    return $errors;
}

/**
 * @return array{nom: string, prenom: string, telephone: string, email: string, adresse: string, photo: string}
 */
private function valuesFromRequest(Collection $data): array
{
    return [
        'nom' => trim((string) ($data->nom ?? '')),
        'prenom' => trim((string) ($data->prenom ?? '')),
        'telephone' => trim((string) ($data->telephone ?? '')),
        'email' => trim((string) ($data->email ?? '')),
        'adresse' => trim((string) ($data->adresse ?? '')),
        'photo' => '',
    ];
}

/**
 * @return array{nom: string, prenom: string, telephone: string, email: string, adresse: string, photo: string, date_creation: string}
 */
private function valuesFromProprietaire(Proprietaire $proprietaire): array
{
    $donnees = $proprietaire->getData();

    $texte = static function (array $donnees, string $cle): string {
        $valeur = $donnees[$cle] ?? '';

        return is_scalar($valeur) ? trim((string) $valeur) : '';
    };

    return [
        'nom' => $texte($donnees, 'nom'),
        'prenom' => $texte($donnees, 'prenom'),
        'telephone' => $texte($donnees, 'telephone'),
        'email' => $texte($donnees, 'email'),
        'adresse' => $texte($donnees, 'adresse'),
        'photo' => $texte($donnees, 'photo'),
        'date_creation' => $texte($donnees, 'date_creation'),
    ];
}

/**
 * @param array{nom: string, prenom: string, telephone: string, email: string, adresse: string, photo: string} $values
 * @param array<string, string> $errors
 */
private function renderForm(
    string $view,
    array $values,
    array $errors,
    ?Proprietaire $proprietaire = null
): void {
    $csrfToken = bin2hex(random_bytes(32));
    $this->session->set('csrf_token', $csrfToken);

    $data = [
        'values' => $values,
        'errors' => $errors,
        'csrfToken' => $csrfToken,
    ];

    if ($proprietaire !== null) {
        $data['proprietaire'] = $proprietaire;
    }

    $this->app->render($view, $data);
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

private function setFlash(string $type, string $message): void
{
    $this->session->set('flash_type', $type);
    $this->session->set('flash_message', $message);
}

/**
 * Fichier photo envoyé par le formulaire, s'il existe.
 */
private function photoEnvoyee(Request $request): ?UploadedFile
{
    $fichiers = $request->getUploadedFiles();
    $fichier = $fichiers['photo'] ?? null;

    return $fichier instanceof UploadedFile ? $fichier : null;
}

public function delete(string $id): void
{
    $request = $this->app->request();
    $data = $request->data;

    // Vérification CSRF
    $csrfToken = $data->csrf_token ?? null;
    $sessionToken = $this->session->get('csrf_token');

    if (
        !$csrfToken ||
        !$sessionToken ||
        !hash_equals($sessionToken, $csrfToken)
    ) {
        $this->app->halt(403, 'Requête invalide.');
        return;
    }

    // Recherche du propriétaire
    $proprietaire = $this->trouverActif($id);

    if ($proprietaire === null) {
        $this->app->halt(404, 'Propriétaire introuvable.');
        return;
    }

    // Vérification des animaux associés
    $animaux = $this->db->fetchAll(
        'SELECT id FROM animaux WHERE proprietaire_id = ?',
        [$id]
    );

    if (count($animaux) > 0) {
        $this->app->halt(
            409,
            'Impossible de supprimer ce propriétaire : des animaux lui sont associés.'
        );
        return;
    }

    // Suppression logique : le propriétaire part dans la corbeille.
    $nomComplet = trim((string) $proprietaire->prenom . ' ' . (string) $proprietaire->nom);

    $proprietaire->deleted_at = date('Y-m-d H:i:s');
    $proprietaire->save();

    Journal::noter(
        $this->db,
        $this->utilisateurId(),
        Journal::ACTION_CORBEILLE,
        'proprietaire',
        (int) $id,
        'Propriétaire : ' . $nomComplet
    );

    $this->setFlash('success', 'Propriétaire déplacé dans la corbeille.');

    $this->app->redirect('/proprietaires');
}

    /**
     * Restaure un propriétaire depuis la corbeille.
     */
    public function restaurer(string $id): void
    {
        $request = $this->app->request();
        $data = $request->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $proprietaire = new Proprietaire($this->db);
        $proprietaire->find($id);

        if (!$proprietaire->isHydrated() || $proprietaire->deleted_at === null) {
            $this->app->halt(404, 'Propriétaire introuvable dans la corbeille.');
            return;
        }

        $proprietaire->deleted_at = null;
        $proprietaire->save();

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_RESTAURATION,
            'proprietaire',
            (int) $id,
            'Propriétaire : ' . trim((string) $proprietaire->prenom . ' ' . (string) $proprietaire->nom)
        );

        $this->setFlash('success', 'Propriétaire restauré avec succès.');

        $this->app->redirect('/corbeille?type=proprietaires');
    }

    /**
     * Suppression définitive, réservée à l'administrateur.
     */
    public function supprimerDefinitivement(string $id): void
    {
        $request = $this->app->request();
        $data = $request->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        if (!$this->estAdministrateur()) {
            $this->app->halt(403, 'Action réservée à l\'administrateur.');
            return;
        }

        $proprietaire = new Proprietaire($this->db);
        $proprietaire->find($id);

        if (!$proprietaire->isHydrated() || $proprietaire->deleted_at === null) {
            $this->app->halt(404, 'Propriétaire introuvable dans la corbeille.');
            return;
        }

        $animaux = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM animaux WHERE proprietaire_id = ?',
            [$id]
        );

        if ($animaux > 0) {
            $this->app->halt(
                409,
                'Impossible de supprimer définitivement ce propriétaire : des animaux lui sont associés.'
            );
            return;
        }

        $nomComplet = trim((string) $proprietaire->prenom . ' ' . (string) $proprietaire->nom);
        $anciennePhoto = $proprietaire->photo;

        if (!$proprietaire->delete()) {
            $this->app->halt(500, 'Erreur lors de la suppression.');
            return;
        }

        if (is_string($anciennePhoto)) {
            PhotoStorage::supprimer($anciennePhoto);
        }

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_SUPPRESSION_DEFINITIVE,
            'proprietaire',
            (int) $id,
            'Propriétaire : ' . $nomComplet
        );

        $this->setFlash('success', 'Propriétaire supprimé définitivement.');

        $this->app->redirect('/corbeille?type=proprietaires');
    }

    /**
     * Propriétaire actif (hors corbeille), ou null.
     */
    private function trouverActif(string $id): ?Proprietaire
    {
        $proprietaire = new Proprietaire($this->db);
        $proprietaire->find($id);

        if (!$proprietaire->isHydrated() || $proprietaire->deleted_at !== null) {
            return null;
        }

        return $proprietaire;
    }

    /**
     * @param mixed $token
     */
    private function csrfIsValid($token): bool
    {
        $sessionToken = $this->session->get('csrf_token');

        if (!is_string($token) || !is_string($sessionToken)) {
            return false;
        }

        if ($token === '' || $sessionToken === '') {
            return false;
        }

        return hash_equals($sessionToken, $token);
    }

    private function utilisateurId(): ?int
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['id'])) {
            return null;
        }

        return (int) $utilisateur['id'];
    }

    private function estAdministrateur(): bool
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['role'])) {
            return false;
        }

        return in_array($utilisateur['role'], ['admin', 'administrateur'], true);
    }
}
