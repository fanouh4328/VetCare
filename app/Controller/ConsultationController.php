<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Consultation;
use DateTime;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Consultations : liste et ajout.
 *
 * Le détail et la modification d'une consultation relèvent d'autres tâches du TODO.
 */
class ConsultationController
{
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
     * Liste des consultations, de la plus récente à la plus ancienne.
     */
    public function index(): void
    {
        $consultations = $this->db->fetchAll(
            'SELECT c.id, c.animal_id, c.date_consultation, c.motif, c.diagnostic, c.traitement,'
            . ' a.nom AS animal_nom, a.espece AS animal_espece,'
            . ' p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
            . ' u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom'
            . ' FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
            . ' LEFT JOIN utilisateurs u ON u.id = c.utilisateur_id'
            . ' ORDER BY c.date_consultation DESC, c.id DESC'
        );

        $this->app->render('consultations/index', [
            'consultations' => $consultations,
        ]);
    }

    /**
     * Formulaire d'ajout d'une consultation.
     */
    public function create(): void
    {
        $this->renderForm([
            'animal_id' => '',
            'date_consultation' => date('Y-m-d\TH:i'),
            'motif' => '',
            'diagnostic' => '',
            'traitement' => '',
            'notes' => '',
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

        $values = [
            'animal_id' => trim((string) ($data->animal_id ?? '')),
            'date_consultation' => trim((string) ($data->date_consultation ?? '')),
            'motif' => trim((string) ($data->motif ?? '')),
            'diagnostic' => trim((string) ($data->diagnostic ?? '')),
            'traitement' => trim((string) ($data->traitement ?? '')),
            'notes' => trim((string) ($data->notes ?? '')),
        ];

        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm($values, $errors);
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
        $consultation->save();

        $this->app->redirect('/consultations');
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     */
    private function renderForm(array $values, array $errors): void
    {
        $this->app->render('consultations/create', [
            'animaux' => $this->db->fetchAll(
                'SELECT a.id, a.nom, a.espece, p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom'
                . ' FROM animaux a INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
                . ' ORDER BY a.nom, a.id'
            ),
            'values' => $values,
            'errors' => $errors,
            'csrfToken' => $this->newCsrfToken(),
        ]);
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
