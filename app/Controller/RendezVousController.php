<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Consultation;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

class RendezVousController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        $request = $this->app->request();
        $date = trim((string) ($request->query->date ?? date('Y-m-d')));

        if ($this->parseDate($date) === null) {
            $date = date('Y-m-d');
        }

        [$creneaux, $libres] = $this->construireCreneaux($date);

        $animaux = $this->db->fetchAll(
            'SELECT a.id, a.nom, a.espece, p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom'
            . ' FROM animaux a INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
            . ' ORDER BY a.nom, a.id'
        );

        $this->app->render('consultations/rendez_vous', [
            'date' => $date,
            'dateLisible' => $this->dateLisible($date),
            'creneaux' => $creneaux,
            'creneauxLibres' => $libres,
            'animaux' => $animaux,
            'values' => [
                'animal_id' => '',
                'motif' => '',
            ],
            'errors' => [],
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    public function reserver(): void
    {
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $date = trim((string) ($data->date ?? ''));
        $heure = trim((string) ($data->heure ?? ''));
        $animalId = trim((string) ($data->animal_id ?? ''));
        $motif = trim((string) ($data->motif ?? ''));

        if ($this->parseDate($date) === null) {
            $date = date('Y-m-d');
        }

        [$creneaux, $libres] = $this->construireCreneaux($date);

        $animaux = $this->db->fetchAll(
            'SELECT a.id, a.nom, a.espece, p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom'
            . ' FROM animaux a INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
            . ' ORDER BY a.nom, a.id'
        );

        $errors = [];

        if ($animalId === '' || !ctype_digit($animalId)) {
            $errors['animal_id'] = 'Choisissez un animal.';
        }

        $heurePrise = false;
        foreach ($creneaux as $creneau) {
            if ($creneau['heure'] === $heure && $creneau['libre'] === false) {
                $heurePrise = true;
            }
        }

        if ($heure === '' || $heurePrise) {
            $errors['heure'] = 'Cet horaire est déjà pris ou déjà passé. Choisissez-en un autre.';
        }

        if ($errors !== []) {
            $this->app->render('consultations/rendez_vous', [
                'date' => $date,
                'dateLisible' => $this->dateLisible($date),
                'creneaux' => $creneaux,
                'creneauxLibres' => $libres,
                'animaux' => $animaux,
                'values' => [
                    'animal_id' => $animalId,
                    'motif' => $motif,
                ],
                'errors' => $errors,
                'csrfToken' => $this->newCsrfToken(),
                'flash' => $this->consumeFlash(),
            ]);
            return;
        }

        $utilisateur = $this->session->get('utilisateur');
        $utilisateurId = is_array($utilisateur) ? (int) ($utilisateur['id'] ?? 0) : 0;
        if ($utilisateurId <= 0) {
            $utilisateurId = 1;
        }

        $consultation = new Consultation($this->db);
        $consultation->animal_id = (int) $animalId;
        $consultation->utilisateur_id = $utilisateurId;
        $consultation->date_consultation = $date . ' ' . $heure . (strlen($heure) === 5 ? ':00' : '');
        $consultation->motif = $motif !== '' ? $motif : 'Rendez-vous';
        $consultation->statut = Consultation::STATUT_EN_ATTENTE;
        $consultation->save();

        $this->setFlash('success', 'Rendez-vous enregistré.');

        $this->app->redirect('/consultations/' . $consultation->id);
    }

    /**
     * @return array{0: array<int, array{heure: string, libre: bool}>, 1: int}
     */
    private function construireCreneaux(string $date): array
    {
        $prises = [];

        $rows = $this->db->fetchAll(
            'SELECT date_consultation FROM consultations'
            . ' WHERE substr(date_consultation, 1, 10) = ? AND statut <> ?',
            [$date, Consultation::STATUT_ANNULE]
        );

        foreach ($rows as $row) {
            $data = $row instanceof Collection ? $row->getData() : (array) $row;
            $dt = (string) ($data['date_consultation'] ?? '');
            if (strlen($dt) >= 16) {
                $prises[] = substr($dt, 11, 5);
            }
        }

        $creneaux = [];
        $libres = 0;

        for ($i = 0; $i < 18; $i++) {
            $minutes = 8 * 60 + $i * 30;
            $heure = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);

            $passe = false;
            $maintenant = new \DateTime();
            if ($date < $maintenant->format('Y-m-d')) {
                $passe = true;
            } elseif ($date === $maintenant->format('Y-m-d')) {
                if ($heure <= $maintenant->format('H:i')) {
                    $passe = true;
                }
            }

            $libre = !in_array($heure, $prises, true) && !$passe;
            if ($libre) {
                $libres++;
            }

            $creneaux[] = [
                'heure' => $heure,
                'libre' => $libre,
            ];
        }

        return [$creneaux, $libres];
    }

    private function parseDate(string $value): ?\DateTime
    {
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        return $date === false ? null : $date;
    }

    private function dateLisible(string $date): string
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $date);
        if ($dt === false) {
            return $date;
        }

        return $dt->format('d/m/Y');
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