<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Animal;
use DateTime;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Animaux : fiche détail, modification et suppression.
 *
 * La liste et l'ajout d'un animal relèvent d'autres tâches du TODO.
 */
class AnimalController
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
        $animal = new Animal($this->db);
        $animal->find((int) $id);

        if (!$animal->isHydrated()) {
            $this->app->halt(404, 'Animal introuvable.');
            return;
        }

        $this->app->render('animals/edit', [
            'animal' => $animal,
            'proprietaires' => $this->db->fetchAll(
                'SELECT id, nom, prenom FROM proprietaires ORDER BY nom, prenom'
            ),
            'values' => $this->valuesFromAnimal($animal),
            'errors' => [],
            'csrfToken' => $this->newCsrfToken(),
        ]);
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

        $animal = new Animal($this->db);
        $animal->find($animalId);

        if (!$animal->isHydrated()) {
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
        ];

        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->app->render('animals/edit', [
                'animal' => $animal,
                'proprietaires' => $this->db->fetchAll(
                    'SELECT id, nom, prenom FROM proprietaires ORDER BY nom, prenom'
                ),
                'values' => $values,
                'errors' => $errors,
                'csrfToken' => $this->newCsrfToken(),
            ]);
            return;
        }

        $animal->proprietaire_id = $values['proprietaire_id'];
        $animal->nom = $values['nom'];
        $animal->espece = $values['espece'];
        $animal->race = $values['race'] !== '' ? $values['race'] : null;
        $animal->sexe = $values['sexe'] !== '' ? $values['sexe'] : null;
        $animal->date_naissance = $values['date_naissance'] !== '' ? $values['date_naissance'] : null;
        $animal->save();

        $this->app->redirect('/animaux/' . $animalId);
    }

    /**
     * Supprime un animal s'il n'a aucune consultation.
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

        $animal = new Animal($this->db);
        $animal->find($animalId);

        if (!$animal->isHydrated()) {
            $this->app->halt(404, 'Animal introuvable.');
            return;
        }

        $consultations = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM consultations WHERE animal_id = ?',
            [$animalId]
        );

        if ($consultations > 0) {
            $this->renderShow(
                $animalId,
                'Suppression impossible : cet animal possède '
                . $consultations
                . ' consultation(s) enregistrée(s).'
            );
            return;
        }

        $animal->delete();

        $this->app->redirect('/consultations');
    }

    private function renderShow(int $animalId, ?string $error): void
    {
        $animal = $this->db->fetchRow(
            'SELECT a.*, p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom,'
            . ' p.telephone AS proprietaire_telephone, p.email AS proprietaire_email,'
            . ' p.adresse AS proprietaire_adresse'
            . ' FROM animaux a INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
            . ' WHERE a.id = ?',
            [$animalId]
        );

        if ($animal === null) {
            $this->app->halt(404, 'Animal introuvable.');
            return;
        }

        $this->app->render('animals/show', [
            'animal' => $animal,
            'error' => $error,
            'csrfToken' => $this->newCsrfToken(),
        ]);
    }

    /**
     * @return array{proprietaire_id: int, nom: string, espece: string, race: string, sexe: string, date_naissance: string}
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
        ];
    }

    /**
     * @param array{proprietaire_id: int, nom: string, espece: string, race: string, sexe: string, date_naissance: string} $values
     *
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

        if ($values['proprietaire_id'] <= 0 || $this->proprietaireExists($values['proprietaire_id']) === false) {
            $errors['proprietaire_id'] = 'Choisissez un propriétaire existant.';
        }

        if (!in_array($values['sexe'], ['', 'Mâle', 'Femelle', 'Inconnu'], true)) {
            $errors['sexe'] = 'Le sexe doit être Mâle, Femelle ou Inconnu.';
        }

        if ($values['date_naissance'] !== '') {
            $date = DateTime::createFromFormat('Y-m-d', $values['date_naissance']);

            if ($date === false || $date->format('Y-m-d') !== $values['date_naissance']) {
                $errors['date_naissance'] = 'Date invalide (format attendu : AAAA-MM-JJ).';
            }
        }

        return $errors;
    }

    private function proprietaireExists(int $proprietaireId): bool
    {
        $count = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM proprietaires WHERE id = ?',
            [$proprietaireId]
        );

        return $count > 0;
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
