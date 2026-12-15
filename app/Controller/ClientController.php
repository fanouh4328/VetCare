<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Animal;
use App\Model\Consultation;
use App\Model\Proprietaire;
use App\Utils\Journal;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Espace client : accueil, ajout d'animaux, ajout de clients et rendez-vous.
 *
 * Un compte client (rôle « client ») est relié à sa fiche propriétaire par
 * l'adresse e-mail commune.
 */
class ClientController
{
    private const RENDEZ_VOUS_LIMITE = 20;
    private const PROCHAINS_LIMITE = 8;
    private const SEXES = ['', 'Mâle', 'Femelle', 'Inconnu'];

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
     * Accueil de l'espace client : fiche client, animaux et prochains rendez-vous.
     */
    public function index(): void
    {
        $client = $this->clientCourant();
        $animaux = [];
        $rendezVous = [];
        $enAttente = 0;
        $confirmes = 0;

        if ($client !== null) {
            $animaux = $this->db->fetchAll(
                'SELECT id, nom, espece, race, sexe, date_naissance, photo'
                . ' FROM animaux'
                . ' WHERE proprietaire_id = ? AND deleted_at IS NULL'
                . ' ORDER BY nom ASC, id ASC',
                [(int) $client['id']]
            );

            $rendezVous = $this->prochainsRendezVous((int) $client['id']);
            $enAttente = $this->compterRendezVous((int) $client['id'], Consultation::STATUT_EN_ATTENTE);
            $confirmes = $this->compterRendezVous((int) $client['id'], Consultation::STATUT_CONFIRME);
        }

        $this->app->render('client/accueil', [
            'utilisateur' => $this->utilisateur(),
            'client' => $client,
            'animaux' => $animaux,
            'rendezVous' => $rendezVous,
            'enAttente' => $enAttente,
            'confirmes' => $confirmes,
            'rdvAujourdhui' => $client !== null ? $this->compterRendezVousDuJour((int) $client['id']) : 0,
            'statuts' => Consultation::STATUTS,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Formulaire d'ajout d'un animal pour le client connecté.
     */
    public function animalCreate(): void
    {
        $client = $this->clientCourant();

        if ($client === null) {
            $this->setFlash('error', 'Créez d\'abord votre fiche client pour ajouter un animal.');
            $this->app->redirect('/client/clients/create');
            return;
        }

        $this->renderAnimalForm($client, [
            'nom' => '',
            'espece' => '',
            'race' => '',
            'sexe' => '',
            'date_naissance' => '',
        ], []);
    }

    /**
     * Enregistre un animal rattaché au client connecté.
     */
    public function animalStore(): void
    {
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $client = $this->clientCourant();

        if ($client === null) {
            $this->setFlash('error', 'Créez d\'abord votre fiche client pour ajouter un animal.');
            $this->app->redirect('/client/clients/create');
            return;
        }

        $values = [
            'nom' => trim((string) ($data->nom ?? '')),
            'espece' => trim((string) ($data->espece ?? '')),
            'race' => trim((string) ($data->race ?? '')),
            'sexe' => trim((string) ($data->sexe ?? '')),
            'date_naissance' => trim((string) ($data->date_naissance ?? '')),
        ];

        $errors = $this->validateAnimal($values);

        if ($errors !== []) {
            $this->renderAnimalForm($client, $values, $errors);
            return;
        }

        $animal = new Animal($this->db);
        $animal->proprietaire_id = (int) $client['id'];
        $animal->nom = $values['nom'];
        $animal->espece = $values['espece'];
        $animal->race = $values['race'] !== '' ? $values['race'] : null;
        $animal->sexe = $values['sexe'] !== '' ? $values['sexe'] : null;
        $animal->date_naissance = $values['date_naissance'] !== '' ? $values['date_naissance'] : null;
        $animal->save();

        $this->setFlash('success', 'Animal ajouté avec succès.');

        $this->app->redirect('/client/accueil');
    }

    /**
     * Formulaire d'ajout d'un client (fiche propriétaire).
     */
    public function clientCreate(): void
    {
        $this->renderClientForm([
            'nom' => '',
            'prenom' => '',
            'telephone' => '',
            'email' => '',
            'adresse' => '',
        ], []);
    }

    /**
     * Enregistre un nouveau client (fiche propriétaire).
     */
    public function clientStore(): void
    {
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $values = [
            'nom' => trim((string) ($data->nom ?? '')),
            'prenom' => trim((string) ($data->prenom ?? '')),
            'telephone' => trim((string) ($data->telephone ?? '')),
            'email' => trim((string) ($data->email ?? '')),
            'adresse' => trim((string) ($data->adresse ?? '')),
        ];

        $errors = $this->validateClient($values);

        if ($errors !== []) {
            $this->renderClientForm($values, $errors);
            return;
        }

        $proprietaire = new Proprietaire($this->db);
        $proprietaire->nom = $values['nom'];
        $proprietaire->prenom = $values['prenom'];
        $proprietaire->telephone = $values['telephone'] !== '' ? $values['telephone'] : null;
        $proprietaire->email = $values['email'] !== '' ? $values['email'] : null;
        $proprietaire->adresse = $values['adresse'] !== '' ? $values['adresse'] : null;
        $proprietaire->save();

        Journal::noter(
            $this->db,
            $this->utilisateurId(),
            Journal::ACTION_CREATION,
            'proprietaire',
            (int) $proprietaire->id,
            'Client : ' . $values['nom'] . ' ' . $values['prenom']
        );

        $this->setFlash('success', 'Client ajouté avec succès.');

        $this->app->redirect('/client/accueil');
    }

    /**
     * Rendez-vous du client : liste et formulaire de prise de rendez-vous.
     */
    public function rendezVous(): void
    {
        $client = $this->clientCourant();

        if ($client === null) {
            $this->setFlash('error', 'Créez d\'abord votre fiche client pour prendre un rendez-vous.');
            $this->app->redirect('/client/clients/create');
            return;
        }

        $this->renderRendezVousForm($client, [
            'animal_id' => '',
            'date' => '',
            'heure' => '',
            'motif' => '',
        ], []);
    }

    /**
     * Enregistre un rendez-vous demandé par le client (date et heure choisies).
     */
    public function rdvStore(): void
    {
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $client = $this->clientCourant();

        if ($client === null) {
            $this->setFlash('error', 'Créez d\'abord votre fiche client pour prendre un rendez-vous.');
            $this->app->redirect('/client/clients/create');
            return;
        }

        $values = [
            'animal_id' => trim((string) ($data->animal_id ?? '')),
            'date' => trim((string) ($data->date ?? '')),
            'heure' => trim((string) ($data->heure ?? '')),
            'motif' => trim((string) ($data->motif ?? '')),
        ];

        $errors = $this->validateRendezVous($client, $values);

        if ($errors !== []) {
            $this->renderRendezVousForm($client, $values, $errors);
            return;
        }

        $consultation = new Consultation($this->db);
        $consultation->animal_id = (int) $values['animal_id'];
        $consultation->utilisateur_id = $this->utilisateurId();
        $consultation->date_consultation = $values['date'] . ' ' . $values['heure'] . ':00';
        $consultation->motif = $values['motif'] !== '' ? $values['motif'] : 'Rendez-vous';
        $consultation->statut = Consultation::STATUT_EN_ATTENTE;
        $consultation->save();

        $this->setFlash('success', 'Rendez-vous enregistré.');

        $this->app->redirect('/client/rendez-vous');
    }

    /**
     * @param array<string, mixed> $client
     * @param array<string, string> $values
     * @param array<string, string> $errors
     */
    private function renderAnimalForm(array $client, array $values, array $errors): void
    {
        $this->app->render('client/animal_create', [
            'client' => $client,
            'values' => $values,
            'errors' => $errors,
            'sexes' => self::SEXES,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     */
    private function renderClientForm(array $values, array $errors): void
    {
        $this->app->render('client/client_create', [
            'values' => $values,
            'errors' => $errors,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @param array<string, mixed> $client
     * @param array<string, string> $values
     * @param array<string, string> $errors
     */
    private function renderRendezVousForm(array $client, array $values, array $errors): void
    {
        $animaux = $this->db->fetchAll(
            'SELECT id, nom, espece FROM animaux'
            . ' WHERE proprietaire_id = ? AND deleted_at IS NULL'
            . ' ORDER BY nom ASC, id ASC',
            [(int) $client['id']]
        );

        $this->app->render('client/rendez_vous', [
            'client' => $client,
            'animaux' => $animaux,
            'rendezVous' => $this->tousRendezVous((int) $client['id']),
            'statuts' => Consultation::STATUTS,
            'values' => $values,
            'errors' => $errors,
            'aujourdhui' => date('Y-m-d'),
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @param array<string, string> $values
     * @return array<string, string>
     */
    private function validateAnimal(array $values): array
    {
        $errors = [];

        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        }

        if ($values['espece'] === '') {
            $errors['espece'] = 'L\'espèce est obligatoire.';
        }

        if (!in_array($values['sexe'], self::SEXES, true)) {
            $errors['sexe'] = 'Choisissez un sexe valide.';
        }

        if ($values['date_naissance'] !== '') {
            $date = \DateTime::createFromFormat('Y-m-d', $values['date_naissance']);

            if ($date === false || $date->format('Y-m-d') !== $values['date_naissance']) {
                $errors['date_naissance'] = 'La date de naissance n\'est pas valide.';
            } elseif ($values['date_naissance'] > date('Y-m-d')) {
                $errors['date_naissance'] = 'La date de naissance ne peut pas être dans le futur.';
            }
        }

        return $errors;
    }

    /**
     * @param array<string, string> $values
     * @return array<string, string>
     */
    private function validateClient(array $values): array
    {
        $errors = [];

        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        }

        if ($values['prenom'] === '') {
            $errors['prenom'] = 'Le prénom est obligatoire.';
        }

        if ($values['email'] !== '') {
            if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'L\'adresse e-mail n\'est pas valide.';
            } elseif ($this->emailClientExiste($values['email'])) {
                $errors['email'] = 'Un client utilise déjà cette adresse e-mail.';
            }
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $client
     * @param array<string, string> $values
     * @return array<string, string>
     */
    private function validateRendezVous(array $client, array $values): array
    {
        $errors = [];

        $animalId = $values['animal_id'];
        $animal = null;

        if ($animalId === '' || !ctype_digit($animalId)) {
            $errors['animal_id'] = 'Choisissez un animal.';
        } else {
            $animal = $this->db->fetchRow(
                'SELECT id FROM animaux WHERE id = ? AND proprietaire_id = ? AND deleted_at IS NULL',
                [(int) $animalId, (int) $client['id']]
            );

            if ($animal === null) {
                $errors['animal_id'] = 'Choisissez un animal.';
            }
        }

        $dateValide = false;

        if ($values['date'] === '') {
            $errors['date'] = 'Choisissez une date.';
        } else {
            $date = \DateTime::createFromFormat('Y-m-d', $values['date']);

            if ($date === false || $date->format('Y-m-d') !== $values['date']) {
                $errors['date'] = 'La date n\'est pas valide.';
            } elseif ($values['date'] < date('Y-m-d')) {
                $errors['date'] = 'La date doit être aujourd\'hui ou plus tard.';
            } else {
                $dateValide = true;
            }
        }

        $heureValide = false;

        if ($values['heure'] === '') {
            $errors['heure'] = 'Choisissez une heure.';
        } elseif (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $values['heure']) !== 1) {
            $errors['heure'] = 'L\'heure n\'est pas valide.';
        } else {
            $heureValide = true;
        }

        if ($dateValide && $heureValide && $animal !== null) {
            $prise = $this->db->fetchRow(
                'SELECT id FROM consultations WHERE date_consultation = ? AND statut <> ?',
                [$values['date'] . ' ' . $values['heure'] . ':00', Consultation::STATUT_ANNULE]
            );

            if ($prise !== null) {
                $errors['heure'] = 'Cet horaire est déjà pris. Choisissez une autre heure.';
            }
        }

        return $errors;
    }

    private function emailClientExiste(string $email): bool
    {
        $ligne = $this->db->fetchRow(
            'SELECT id FROM proprietaires WHERE deleted_at IS NULL AND LOWER(email) = LOWER(?)',
            [$email]
        );

        return $ligne !== null;
    }

    /**
     * @return array<int, mixed>
     */
    private function prochainsRendezVous(int $proprietaireId): array
    {
        return $this->db->fetchAll(
            'SELECT c.id, c.date_consultation, c.motif, c.statut, a.nom AS animal_nom'
            . ' FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' WHERE a.proprietaire_id = ? AND a.deleted_at IS NULL AND c.date_consultation >= ?'
            . ' ORDER BY c.date_consultation ASC, c.id ASC'
            . ' LIMIT ' . self::PROCHAINS_LIMITE,
            [$proprietaireId, date('Y-m-d H:i:s')]
        );
    }

    private function compterRendezVous(int $proprietaireId, string $statut): int
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' WHERE a.proprietaire_id = ? AND a.deleted_at IS NULL'
            . ' AND c.date_consultation >= ? AND c.statut = ?',
            [$proprietaireId, date('Y-m-d H:i:s'), $statut]
        );
    }

    private function compterRendezVousDuJour(int $proprietaireId): int
    {
        return (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' WHERE a.proprietaire_id = ? AND a.deleted_at IS NULL'
            . ' AND date(c.date_consultation) = ?',
            [$proprietaireId, date('Y-m-d')]
        );
    }

    /**
     * @return array<int, mixed>
     */
    private function tousRendezVous(int $proprietaireId): array
    {
        return $this->db->fetchAll(
            'SELECT c.id, c.date_consultation, c.motif, c.statut, a.nom AS animal_nom'
            . ' FROM consultations c'
            . ' INNER JOIN animaux a ON a.id = c.animal_id'
            . ' WHERE a.proprietaire_id = ? AND a.deleted_at IS NULL'
            . ' ORDER BY c.date_consultation DESC, c.id DESC'
            . ' LIMIT ' . self::RENDEZ_VOUS_LIMITE,
            [$proprietaireId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    private function utilisateur(): ?array
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur)) {
            return null;
        }

        return $utilisateur;
    }

    private function utilisateurId(): int
    {
        $utilisateur = $this->utilisateur();

        return $utilisateur !== null ? (int) ($utilisateur['id'] ?? 0) : 0;
    }

    /**
     * Fiche propriétaire reliée au compte client par l'adresse e-mail.
     *
     * @return array<string, mixed>|null
     */
    private function clientCourant(): ?array
    {
        $id = $this->utilisateurId();

        if ($id <= 0) {
            return null;
        }

        $compte = $this->db->fetchRow(
            'SELECT email FROM utilisateurs WHERE id = ?',
            [$id]
        );

        if ($compte === null) {
            return null;
        }

        $email = trim((string) ($compte['email'] ?? ''));

        if ($email === '') {
            return null;
        }

        $client = $this->db->fetchRow(
            'SELECT id, nom, prenom, telephone, email, adresse'
            . ' FROM proprietaires'
            . ' WHERE deleted_at IS NULL AND LOWER(email) = LOWER(?)'
            . ' ORDER BY id ASC LIMIT 1',
            [$email]
        );

        if ($client === null) {
            return null;
        }

        return $client->getData();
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
