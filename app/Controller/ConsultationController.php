<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Consultation;
use DateTime;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

/**
 * Consultations : liste, détail, ajout, modification et suppression.
 */
class ConsultationController
{
    /** Nombre de consultations affichées par page. */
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
     * Liste des consultations : recherche, période, tri et pagination.
     */
    public function index(): void
    {
        $query = $this->app->request()->query->getData();

        $search = trim((string) ($query['q'] ?? ''));

        if (strlen($search) > 100) {
            $search = substr($search, 0, 100);
        }

        $du = $this->dateFilter($query['du'] ?? null);
        $au = $this->dateFilter($query['au'] ?? null);

        $tri = (string) ($query['tri'] ?? 'recent');

        if (!in_array($tri, ['recent', 'ancien'], true)) {
            $tri = 'recent';
        }

        $page = max(1, (int) ($query['page'] ?? 1));

        $conditions = [];
        $params = [];

        if ($search !== '') {
            $pattern = '%' . $this->escapeLike($search) . '%';

            $conditions[] = "(c.motif LIKE ? ESCAPE '\\'"
                . " OR c.diagnostic LIKE ? ESCAPE '\\'"
                . " OR c.traitement LIKE ? ESCAPE '\\'"
                . " OR a.nom LIKE ? ESCAPE '\\'"
                . " OR p.nom LIKE ? ESCAPE '\\'"
                . " OR p.prenom LIKE ? ESCAPE '\\')";

            $params = [$pattern, $pattern, $pattern, $pattern, $pattern, $pattern];
        }

        if ($du !== null) {
            $conditions[] = 'date(c.date_consultation) >= ?';
            $params[] = $du;
        }

        if ($au !== null) {
            $conditions[] = 'date(c.date_consultation) <= ?';
            $params[] = $au;
        }

        $from = ' FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id';

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        $total = (int) $this->db->fetchField('SELECT COUNT(*)' . $from . $where, $params);
        $totalPages = (int) ceil($total / self::PER_PAGE);

        if ($totalPages > 0 && $page > $totalPages) {
            $page = $totalPages;
        }

        $offset = ($page - 1) * self::PER_PAGE;

        $ordre = $tri === 'ancien'
            ? ' ORDER BY c.date_consultation ASC, c.id ASC'
            : ' ORDER BY c.date_consultation DESC, c.id DESC';

        $sql = 'SELECT c.id, c.animal_id, c.date_consultation, c.motif, c.diagnostic, c.traitement,'
            . ' a.nom AS animal_nom, a.espece AS animal_espece,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
            . ' u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom'
            . $from
            . ' LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id'
            . $where
            . $ordre
            . ' LIMIT ? OFFSET ?';

        $this->app->render('consultations/index', [
            'consultations' => $this->db->fetchAll(
                $sql,
                array_merge($params, [self::PER_PAGE, $offset])
            ),
            'search' => $search,
            'du' => $du ?? '',
            'au' => $au ?? '',
            'tri' => $tri,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Détail d'une consultation.
     *
     * @param string|int $id
     */
    public function show($id): void
    {
        $consultation = $this->findConsultation((int) $id);

        if ($consultation === null) {
            $this->app->halt(404, 'Consultation introuvable.');
            return;
        }

        $this->app->render('consultations/show', [
            'consultation' => $consultation,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Formulaire d'ajout d'une consultation.
     */
    public function create(): void
    {
        $this->renderForm('consultations/create', [
            'animal_id' => '',
            'date_consultation' => date('Y-m-d\TH:i'),
            'motif' => '',
            'diagnostic' => '',
            'traitement' => '',
            'notes' => '',
            'prix' => '0',
        ], []);
    }

    /**
     * Enregistre une nouvelle consultation pour l'utilisateur connecté.
     */
    public function store(): void
    {
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $utilisateur = $this->session->get('utilisateur');
        $utilisateurId = is_array($utilisateur) ? (int) ($utilisateur['id'] ?? 0) : 0;

        if ($utilisateurId <= 0) {
            $this->app->halt(403, 'Utilisateur non identifié.');
            return;
        }

        $values = $this->valuesFromRequest($data->getData());

        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm('consultations/create', $values, $errors);
            return;
        }

        $consultation = new Consultation($this->db);
        $consultation->animal_id = (int) $values['animal_id'];
        $consultation->utilisateur_id = $utilisateurId;
        $consultation->date_consultation = $this->normalizeDate($values['date_consultation']);
        $consultation->motif = $values['motif'];
        $consultation->diagnostic = $values['diagnostic'] !== '' ? $values['diagnostic'] : null;
        $consultation->traitement = $values['traitement'] !== '' ? $values['traitement'] : null;
        $consultation->notes = $values['notes'] !== '' ? $values['notes'] : null;
        $consultation->prix = (float) str_replace(',', '.', $values['prix']);
        $consultation->save();

        $this->setFlash('success', 'Consultation ajoutée avec succès.');

        $this->app->redirect('/consultations/' . $consultation->id);
    }

    /**
     * Formulaire de modification d'une consultation.
     *
     * @param string|int $id
     */
    public function edit($id): void
    {
        $consultation = new Consultation($this->db);
        $consultation->find((int) $id);

        if (!$consultation->isHydrated()) {
            $this->app->halt(404, 'Consultation introuvable.');
            return;
        }

        $this->renderForm(
            'consultations/edit',
            [
                'animal_id' => (string) $consultation->animal_id,
                'date_consultation' => $this->formatForInput((string) $consultation->date_consultation),
                'motif' => (string) $consultation->motif,
                'diagnostic' => (string) $consultation->diagnostic,
                'traitement' => (string) $consultation->traitement,
                'notes' => (string) $consultation->notes,
                'prix' => (string) $consultation->prix,
            ],
            [],
            (int) $id
        );
    }

    /**
     * Enregistre la modification d'une consultation.
     *
     * @param string|int $id
     */
    public function update($id): void
    {
        $consultationId = (int) $id;
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $consultation = new Consultation($this->db);
        $consultation->find($consultationId);

        if (!$consultation->isHydrated()) {
            $this->app->halt(404, 'Consultation introuvable.');
            return;
        }

        $values = $this->valuesFromRequest($data->getData());

        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm('consultations/edit', $values, $errors, $consultationId);
            return;
        }

        $consultation->animal_id = (int) $values['animal_id'];
        $consultation->date_consultation = $this->normalizeDate($values['date_consultation']);
        $consultation->motif = $values['motif'];
        $consultation->diagnostic = $values['diagnostic'] !== '' ? $values['diagnostic'] : null;
        $consultation->traitement = $values['traitement'] !== '' ? $values['traitement'] : null;
        $consultation->notes = $values['notes'] !== '' ? $values['notes'] : null;
        $consultation->prix = (float) str_replace(',', '.', $values['prix']);
        $consultation->save();

        $this->setFlash('success', 'Consultation modifiée avec succès.');

        $this->app->redirect('/consultations/' . $consultationId);
    }

    /**
     * Supprime une consultation.
     *
     * @param string|int $id
     */
    public function destroy($id): void
    {
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $consultation = new Consultation($this->db);
        $consultation->find((int) $id);

        if (!$consultation->isHydrated()) {
            $this->app->halt(404, 'Consultation introuvable.');
            return;
        }

        $consultation->delete();

        $this->setFlash('success', 'Consultation supprimée.');

        $this->app->redirect('/consultations');
    }

    private function findConsultation(int $consultationId): ?Collection
    {
        return $this->db->fetchRow(
            'SELECT c.*,'
            . ' a.nom AS animal_nom, a.espece AS animal_espece, a.race AS animal_race,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
            . ' p.telephone AS proprietaire_telephone, p.email AS proprietaire_email,'
            . ' u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom'
            . ' FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
            . ' LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id'
            . ' WHERE c.id = ?',
            [$consultationId]
        );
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
     * @param array<string, string> $values
     * @param array<string, string> $errors
     */
    private function renderForm(string $template, array $values, array $errors, ?int $consultationId = null): void
    {
        $this->app->render($template, [
            'consultationId' => $consultationId,
            'animaux' => $this->db->fetchAll(
                'SELECT a.id, a.nom, a.espece, p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom'
                . ' FROM animaux a INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
                . ' ORDER BY a.nom, a.id'
            ),
            'values' => $values,
            'errors' => $errors,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, string>
     */
    private function valuesFromRequest(array $data): array
    {
        return [
            'animal_id' => trim((string) ($data['animal_id'] ?? '')),
            'date_consultation' => trim((string) ($data['date_consultation'] ?? '')),
            'motif' => trim((string) ($data['motif'] ?? '')),
            'diagnostic' => trim((string) ($data['diagnostic'] ?? '')),
            'traitement' => trim((string) ($data['traitement'] ?? '')),
            'notes' => trim((string) ($data['notes'] ?? '')),
            'prix' => trim((string) ($data['prix'] ?? '0')),
        ];
    }

    /**
     * @param array<string, string> $values
     *
     * @return array<string, string>
     */
    private function validate(array $values): array
    {
        $errors = [];

        if ($values['animal_id'] === '' || (int) $values['animal_id'] <= 0) {
            $errors['animal_id'] = 'Choisissez un animal.';
        } elseif ($this->animalExists((int) $values['animal_id']) === false) {
            $errors['animal_id'] = "Cet animal n'existe pas.";
        }

        if ($values['date_consultation'] === '') {
            $errors['date_consultation'] = 'La date de la consultation est obligatoire.';
        } elseif ($this->parseDate($values['date_consultation']) === null) {
            $errors['date_consultation'] = 'Date invalide.';
        }

        if ($values['motif'] === '') {
            $errors['motif'] = 'Le motif est obligatoire.';
        }

        $prix = str_replace(',', '.', $values['prix']);
        if (!is_numeric($prix) || (float) $prix < 0) {
            $errors['prix'] = 'Le prix doit être un nombre positif ou zéro.';
        }

        return $errors;
    }

    private function animalExists(int $animalId): bool
    {
        $count = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM animaux WHERE id = ?',
            [$animalId]
        );

        return $count > 0;
    }

    /**
     * Neutralise les jokers LIKE pour qu'ils soient cherchés littéralement.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * Valide un filtre de date AAAA-MM-JJ et le renvoie, sinon null.
     *
     * @param mixed $value
     */
    private function dateFilter($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        $date = DateTime::createFromFormat('Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $value;
    }

    /**
     * Convertit une date stockée en valeur pour un champ datetime-local.
     */
    private function formatForInput(string $value): string
    {
        $date = $this->parseDate($value);

        return $date === null ? str_replace(' ', 'T', $value) : $date->format('Y-m-d\TH:i');
    }

    private function normalizeDate(string $value): string
    {
        $date = $this->parseDate($value);

        return $date === null ? $value : $date->format('Y-m-d H:i:s');
    }

    private function parseDate(string $value): ?DateTime
    {
        $candidate = str_replace('T', ' ', trim($value));

        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
            $date = DateTime::createFromFormat($format, $candidate);

            if ($date !== false) {
                return $date;
            }
        }

        return null;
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

    private function newCsrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->session->set('csrf_token', $token);

        return $token;
    }
}
