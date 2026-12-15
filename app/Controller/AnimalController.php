<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Animal;
use App\Utils\Journal;
use App\Utils\PhotoStorage;
use DateTime;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\net\UploadedFile;
use flight\Session;

/**
 * Animaux : liste, recherche, ajout, fiche détail, modification et suppression.
 */
class AnimalController
{
    /** Nombre d'animaux affichés par page. */
    private const PER_PAGE = 10;

    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    /**
     * Liste des animaux : recherche, filtre par espèce et pagination.
     */
    public function index(): void
    {
        $query = $this->app->request()->query->getData();

        $search = $this->searchTerm();
        $espece = trim((string) ($query['espece'] ?? ''));

        if (strlen($espece) > 50) {
            $espece = substr($espece, 0, 50);
        }

        $page = max(1, (int) ($query['page'] ?? 1));

        $conditions = ['a.deleted_at IS NULL'];
        $params = [];

        if ($search !== '') {
            $pattern = '%' . $this->escapeLike($search) . '%';

            $conditions[] = "(a.nom LIKE ? ESCAPE '\\'"
                . " OR a.espece LIKE ? ESCAPE '\\'"
                . " OR a.race LIKE ? ESCAPE '\\'"
                . " OR p.nom LIKE ? ESCAPE '\\'"
                . " OR p.prenom LIKE ? ESCAPE '\\')";

            $params = [$pattern, $pattern, $pattern, $pattern, $pattern];
        }

        if ($espece !== '') {
            $conditions[] = 'a.espece = ?';
            $params[] = $espece;
        }

        $from = ' FROM animaux a INNER JOIN proprietaires p ON p.id = a.proprietaire_id';
        $where = ' WHERE ' . implode(' AND ', $conditions);

        $total = (int) $this->db->fetchField(
            'SELECT COUNT(*)' . $from . $where,
            $params
        );

        $totalPages = (int) ceil($total / self::PER_PAGE);

        if ($totalPages > 0 && $page > $totalPages) {
            $page = $totalPages;
        }

        $offset = ($page - 1) * self::PER_PAGE;

        $sql = 'SELECT a.id, a.proprietaire_id, a.nom, a.espece, a.race, a.sexe, a.date_naissance, a.photo,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom'
            . $from . $where
            . ' ORDER BY a.nom, a.id LIMIT ? OFFSET ?';

        $this->app->render('animals/index', [
            'animaux' => $this->db->fetchAll(
                $sql,
                array_merge($params, [self::PER_PAGE, $offset])
            ),
            'especes' => $this->db->fetchAll(
                "SELECT DISTINCT espece FROM animaux"
                . " WHERE deleted_at IS NULL AND TRIM(espece) <> ''"
                . " ORDER BY espece"
            ),
            'search' => $search,
            'espece' => $espece,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Formulaire d'ajout d'un animal.
     */
    public function create(): void
    {
        $this->renderForm('animals/create', [
            'proprietaire_id' => '',
            'nom' => '',
            'espece' => '',
            'race' => '',
            'sexe' => '',
            'date_naissance' => '',
            'photo' => '',
        ], []);
    }

    /**
     * Enregistre un nouvel animal.
     */
    public function store(): void
    {
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $values = [
            'proprietaire_id' => (int) ($data->proprietaire_id ?? 0),
            'nom' => trim((string) ($data->nom ?? '')),
            'espece' => trim((string) ($data->espece ?? '')),
            'race' => trim((string) ($data->race ?? '')),
            'sexe' => trim((string) ($data->sexe ?? '')),
            'date_naissance' => trim((string) ($data->date_naissance ?? '')),
            'photo' => '',
        ];

        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm('animals/create', $values, $errors);
            return;
        }

        [$cheminPhoto, $erreurPhoto] = PhotoStorage::enregistrer(
            $this->photoEnvoyee($this->app->request()),
            'animaux'
        );

        if ($erreurPhoto !== null) {
            $errors['photo'] = $erreurPhoto;
            $this->renderForm('animals/create', $values, $errors);
            return;
        }

        $animal = new Animal($this->db);
        $animal->proprietaire_id = $values['proprietaire_id'];
        $animal->nom = $values['nom'];
        $animal->espece = $values['espece'];
        $animal->race = $values['race'] !== '' ? $values['race'] : null;
        $animal->sexe = $values['sexe'] !== '' ? $values['sexe'] : null;
        $animal->date_naissance = $values['date_naissance'] !== '' ? $values['date_naissance'] : null;

        if ($cheminPhoto !== null) {
            $animal->photo = $cheminPhoto;
        }

        $animal->save();

        $this->setFlash('success', 'Animal ajouté avec succès.');

        $this->app->redirect('/animaux/' . $animal->id);
    }

    /**
     * Détails d'un animal : informations, propriétaire et actions.
     *
     * @param string|int $id
     */
    public function show($id): void
    {
        $this->renderShow((int) $id, null);
    }

    /**
     * Formulaire de modification d'un animal.
     *
     * @param string|int $id
     */
    public function edit($id): void
    {
        $animal = $this->trouverActif((int) $id);

        if ($animal === null) {
            $this->app->halt(404, 'Animal introuvable.');
            return;
        }

        $this->renderForm(
            'animals/edit',
            $this->valuesFromAnimal($animal),
            [],
            $animal
        );
    }

    /**
     * Enregistre la modification d'un animal.
     *
     * @param string|int $id
     */
    public function update($id): void
    {
        $animalId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $animal = $this->trouverActif($animalId);

        if ($animal === null) {
            $this->app->halt(404, 'Animal introuvable.');
            return;
        }

        $values = [
            'proprietaire_id' => (int) ($data->proprietaire_id ?? 0),
            'nom' => trim((string) ($data->nom ?? '')),
            'espece' => trim((string) ($data->espece ?? '')),
            'race' => trim((string) ($data->race ?? '')),
            'sexe' => trim((string) ($data->sexe ?? '')),
            'date_naissance' => trim((string) ($data->date_naissance ?? '')),
            'photo' => '',
        ];

        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm('animals/edit', $values, $errors, $animal);
            return;
        }

        [$cheminPhoto, $erreurPhoto] = PhotoStorage::enregistrer(
            $this->photoEnvoyee($this->app->request()),
            'animaux'
        );

        if ($erreurPhoto !== null) {
            $errors['photo'] = $erreurPhoto;
            $this->renderForm('animals/edit', $values, $errors, $animal);
            return;
        }

        $animal->proprietaire_id = $values['proprietaire_id'];
        $animal->nom = $values['nom'];
        $animal->espece = $values['espece'];
        $animal->race = $values['race'] !== '' ? $values['race'] : null;
        $animal->sexe = $values['sexe'] !== '' ? $values['sexe'] : null;
        $animal->date_naissance = $values['date_naissance'] !== '' ? $values['date_naissance'] : null;

        if ($cheminPhoto !== null) {
            $anciennePhoto = $animal->photo;

            if (is_string($anciennePhoto)) {
                PhotoStorage::supprimer($anciennePhoto);
            }

            $animal->photo = $cheminPhoto;
        }

        $animal->save();

        $this->setFlash('success', 'Animal modifié avec succès.');

        $this->app->redirect('/animaux/' . $animalId);
    }

    /**
     * Supprime un animal en le plaçant dans la corbeille.
     *
     * @param string|int $id
     */
    public function destroy($id): void
    {
        $animalId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $animal = $this->trouverActif($animalId);

        if ($animal === null) {
            $this->app->halt(404, 'Animal introuvable.');
            return;
        }

        // Suppression logique : l'animal part dans la corbeille.
        $animal->deleted_at = date('Y-m-d H:i:s');
        $animal->save();

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_CORBEILLE,
            'animal',
            $animalId,
            'Animal : ' . (string) $animal->nom
        );

        $this->setFlash('success', 'Animal déplacé dans la corbeille.');

        $this->app->redirect('/animaux');
    }

    /**
     * Restaure un animal depuis la corbeille.
     *
     * @param string|int $id
     */
    public function restaurer($id): void
    {
        $animalId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $animal = new Animal($this->db);
        $animal->find($animalId);

        if (!$animal->isHydrated() || $animal->deleted_at === null) {
            $this->app->halt(404, 'Animal introuvable dans la corbeille.');
            return;
        }

        $animal->deleted_at = null;
        $animal->save();

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_RESTAURATION,
            'animal',
            $animalId,
            'Animal : ' . (string) $animal->nom
        );

        $this->setFlash('success', 'Animal restauré.');

        $this->app->redirect('/corbeille?type=animaux');
    }

    /**
     * Suppression définitive, réservée à l'administrateur.
     * Refusée si des consultations existent.
     *
     * @param string|int $id
     */
    public function supprimerDefinitivement($id): void
    {
        $animalId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        if (!$this->estAdministrateur()) {
            $this->app->halt(403, 'Action réservée à l\'administrateur.');
            return;
        }

        $animal = new Animal($this->db);
        $animal->find($animalId);

        if (!$animal->isHydrated() || $animal->deleted_at === null) {
            $this->app->halt(404, 'Animal introuvable dans la corbeille.');
            return;
        }

        $consultations = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM consultations WHERE animal_id = ?',
            [$animalId]
        );

        if ($consultations > 0) {
            $this->app->halt(
                409,
                'Suppression définitive impossible : cet animal possède '
                . $consultations
                . ' consultation(s) enregistrée(s).'
            );
            return;
        }

        $nomAnimal = (string) $animal->nom;
        $anciennePhoto = $animal->photo;

        $animal->delete();

        if (is_string($anciennePhoto)) {
            PhotoStorage::supprimer($anciennePhoto);
        }

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_SUPPRESSION_DEFINITIVE,
            'animal',
            $animalId,
            'Animal : ' . $nomAnimal
        );

        $this->setFlash('success', 'Animal supprimé définitivement.');

        $this->app->redirect('/corbeille?type=animaux');
    }

    /**
     * Message à afficher une seule fois, après une redirection.
     *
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
     * Affiche les informations détaillées d'un animal.
     */
    private function renderShow(int $animalId, ?string $error): void
    {
        $animal = $this->db->fetchRow(
            'SELECT a.*, p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
            . ' p.telephone AS proprietaire_telephone, p.email AS proprietaire_email,'
            . ' p.adresse AS proprietaire_adresse'
            . ' FROM animaux a INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
            . ' WHERE a.id = ? AND a.deleted_at IS NULL',
            [$animalId]
        );

        if ($animal === null) {
            $this->app->halt(404, 'Animal introuvable.');
            return;
        }

        $this->app->render('animals/show', [
            'animal' => $animal,
            'consultations' => $this->consultationsFor($animalId),
            'error' => $error,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Consultations d'un animal, de la plus récente à la plus ancienne.
     *
     * @return array<int, mixed>
     */
    private function consultationsFor(int $animalId): array
    {
        return $this->db->fetchAll(
            'SELECT c.id, c.date_consultation, c.motif, c.symptomes, c.diagnostic, c.traitement,'
            . ' c.remarque, c.rappel_date, c.statut,'
            . ' u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom'
            . ' FROM consultations c'
            . ' LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id'
            . ' WHERE c.animal_id = ?'
            . ' ORDER BY c.date_consultation DESC, c.id DESC',
            [$animalId]
        );
    }

    /**
     * Affiche un formulaire.
     *
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    private function renderForm(
        string $template,
        array $values,
        array $errors,
        ?Animal $animal = null
    ): void {
        $this->app->render($template, [
            'animal' => $animal,
            'proprietaires' => $this->db->fetchAll(
                'SELECT id, nom, prenom FROM proprietaires'
                . ' WHERE deleted_at IS NULL ORDER BY nom, prenom'
            ),
            'values' => $values,
            'errors' => $errors,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Récupère les valeurs d'un animal.
     *
     * @return array{proprietaire_id: int, nom: string, espece: string, race: string, sexe: string, date_naissance: string, photo: string}
     */
    private function valuesFromAnimal(Animal $animal): array
    {
        return [
            'proprietaire_id' => (int) $animal->proprietaire_id,
            'nom' => (string) $animal->nom,
            'espece' => (string) $animal->espece,
            'race' => (string) $animal->race,
            'sexe' => (string) $animal->sexe,
            'date_naissance' => (string) $animal->date_naissance,
            'photo' => (string) $animal->photo,
        ];
    }

    /**
     * Terme de recherche saisi par l'utilisateur (borné).
     */
    private function searchTerm(): string
    {
        $query = $this->app->request()->query->getData();
        $search = trim((string) ($query['q'] ?? ''));

        if (strlen($search) > 100) {
            $search = substr($search, 0, 100);
        }

        return $search;
    }

    /**
     * Neutralise les jokers LIKE pour qu'ils soient cherchés littéralement.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(
            ['\\', '%', '_'],
            ['\\\\', '\\%', '\\_'],
            $value
        );
    }

    /**
     * Vérifie les données du formulaire.
     *
     * @param array<string, mixed> $values
     * @return array<string, string>
     */
    private function validate(array $values): array
    {
        $errors = [];

        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        }

        if ($values['espece'] === '') {
            $errors['espece'] = "L'espèce est obligatoire.";
        }

        $proprietaireId = (int) $values['proprietaire_id'];

        if (
            $proprietaireId <= 0
            || $this->proprietaireExists($proprietaireId) === false
        ) {
            $errors['proprietaire_id'] = 'Choisissez un propriétaire existant.';
        }

        if (!in_array($values['sexe'], ['', 'Mâle', 'Femelle', 'Inconnu'], true)) {
            $errors['sexe'] = 'Le sexe doit être Mâle, Femelle ou Inconnu.';
        }

        if ($values['date_naissance'] !== '') {
            $date = DateTime::createFromFormat(
                'Y-m-d',
                $values['date_naissance']
            );

            if (
                $date === false
                || $date->format('Y-m-d') !== $values['date_naissance']
            ) {
                $errors['date_naissance'] = 'Date invalide (format attendu : AAAA-MM-JJ).';
            }
        }

        return $errors;
    }

    /**
     * Vérifie si le propriétaire existe et n'est pas dans la corbeille.
     */
    private function proprietaireExists(int $proprietaireId): bool
    {
        $count = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM proprietaires WHERE id = ? AND deleted_at IS NULL',
            [$proprietaireId]
        );

        return $count > 0;
    }

    /**
     * Vérifie le jeton CSRF.
     *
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

    /**
     * Génère un nouveau jeton CSRF.
     */
    private function newCsrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set('csrf_token', $token);

        return $token;
    }

    /**
     * Récupère la photo envoyée dans le formulaire.
     */
    private function photoEnvoyee(Request $request): ?UploadedFile
    {
        $fichiers = $request->getUploadedFiles();
        $fichier = $fichiers['photo'] ?? null;

        return $fichier instanceof UploadedFile ? $fichier : null;
    }

    /**
     * Récupère un animal actif (hors corbeille), ou null.
     */
    private function trouverActif(int $animalId): ?Animal
    {
        $animal = new Animal($this->db);
        $animal->find($animalId);

        if (!$animal->isHydrated() || $animal->deleted_at !== null) {
            return null;
        }

        return $animal;
    }

    /**
     * Récupère l'identifiant de l'utilisateur connecté.
     */
    private function utilisateurId(): ?int
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['id'])) {
            return null;
        }

        return (int) $utilisateur['id'];
    }

    /**
     * Vérifie si l'utilisateur connecté est administrateur.
     */
    private function estAdministrateur(): bool
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['role'])) {
            return false;
        }

        return in_array(
            $utilisateur['role'],
            ['admin', 'administrateur'],
            true
        );
    }
}