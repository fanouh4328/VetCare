<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Consultation;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Rendez-vous : on choisit un horaire libre dans la journée, et le rendez-vous
 * devient une consultation à cette date.
 */
class RendezVousController
{
    /** Première heure proposée. */
    private const HEURE_OUVERTURE = 8;

    /** Heure de fermeture : aucun créneau ne commence après. */
    private const HEURE_FERMETURE = 17;

    /** Durée d'un créneau, en minutes. */
    private const DUREE_MINUTES = 30;

    /** Motif enregistré quand l'utilisateur n'écrit rien. */
    private const MOTIF_DEFAUT = 'Rendez-vous';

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
     * Affiche les horaires libres d'une journée.
     */
    public function index(): void
    {
        $query = $this->app->request()->query->getData();

        $date = $this->dateDemandee($query['date'] ?? null);

        $this->afficher($date, ['animal_id' => '', 'motif' => self::MOTIF_DEFAUT], []);
    }

    /**
     * Fixe le rendez-vous sur l'horaire choisi.
     */
    public function reserver(): void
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

        $donnees = $data->getData();

        $date = $this->dateDemandee($donnees['date'] ?? null);
        $heure = trim($this->chaine($donnees['heure'] ?? null));

        $values = [
            'animal_id' => trim($this->chaine($donnees['animal_id'] ?? null)),
            'motif' => trim($this->chaine($donnees['motif'] ?? null)),
        ];

        $errors = [];

        if ($values['animal_id'] === '' || (int) $values['animal_id'] <= 0) {
            $errors['animal_id'] = 'Choisissez un animal.';
        } elseif (!$this->animalExiste((int) $values['animal_id'])) {
            $errors['animal_id'] = "Cet animal n'existe pas.";
        }

        $creneaux = $this->creneaux($date);
        $libre = false;

        foreach ($creneaux as $creneau) {
            if ($creneau['heure'] === $heure && $creneau['libre'] === true) {
                $libre = true;
                break;
            }
        }

        if ($heure === '' || !$this->estDansLaListe($creneaux, $heure)) {
            $errors['heure'] = 'Choisissez un horaire dans la liste.';
        } elseif (!$libre) {
            $errors['heure'] = 'Cet horaire est déjà pris ou déjà passé. Choisissez-en un autre.';
        }

        if ($errors !== []) {
            $this->afficher($date, $values, $errors);
            return;
        }

        $consultation = new Consultation($this->db);
        $consultation->animal_id = (int) $values['animal_id'];
        $consultation->utilisateur_id = $utilisateurId;
        $consultation->date_consultation = $date . ' ' . $heure . ':00';
        $consultation->motif = $values['motif'] !== '' ? $values['motif'] : self::MOTIF_DEFAUT;
        $consultation->save();

        $this->setFlash(
            'success',
            'Rendez-vous fixé le ' . $this->dateEnFrancais($date) . ' à ' . $heure . '.'
        );

        $this->app->redirect('/consultations/' . $consultation->id);
    }

    /**
     * Liste des créneaux de la journée, avec l'indication « libre ».
     *
     * @return array<int, array{heure: string, libre: bool}>
     */
    private function creneaux(string $date): array
    {
        $jour = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($jour === false) {
            return [];
        }

        $occupations = $this->occupations($date);
        $maintenant = new DateTimeImmutable('now');
        $debut = $jour->setTime(self::HEURE_OUVERTURE, 0);
        $fin = $jour->setTime(self::HEURE_FERMETURE, 0);

        $creneaux = [];

        for ($heure = $debut; $heure < $fin; $heure = $heure->modify('+' . self::DUREE_MINUTES . ' minutes')) {
            $creneaux[] = [
                'heure' => $heure->format('H:i'),
                'libre' => $heure > $maintenant && !$this->estPris($heure, $occupations),
            ];
        }

        return $creneaux;
    }

    /**
     * Heures de début des consultations déjà enregistrées ce jour-là.
     *
     * @return DateTimeImmutable[]
     */
    private function occupations(string $date): array
    {
        $lignes = $this->db->fetchAll(
            'SELECT date_consultation FROM consultations WHERE date(date_consultation) = ?',
            [$date]
        );

        $debuts = [];

        foreach ($lignes as $ligne) {
            $donnees = is_array($ligne) ? $ligne : $ligne->getData();
            $debut = $this->parseDate($this->chaine($donnees['date_consultation'] ?? ''));

            if ($debut !== null) {
                $debuts[] = $debut;
            }
        }

        return $debuts;
    }

    /**
     * @param DateTimeImmutable[] $occupations
     */
    private function estPris(DateTimeImmutable $debut, array $occupations): bool
    {
        $fin = $debut->modify('+' . self::DUREE_MINUTES . ' minutes');

        foreach ($occupations as $occupation) {
            $finOccupation = $occupation->modify('+' . self::DUREE_MINUTES . ' minutes');

            if ($debut < $finOccupation && $occupation < $fin) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int, array{heure: string, libre: bool}> $creneaux
     */
    private function estDansLaListe(array $creneaux, string $heure): bool
    {
        foreach ($creneaux as $creneau) {
            if ($creneau['heure'] === $heure) {
                return true;
            }
        }

        return false;
    }

    private function animalExiste(int $animalId): bool
    {
        $total = (int) $this->db->fetchField(
            'SELECT COUNT(*) FROM animaux WHERE id = ? AND deleted_at IS NULL',
            [$animalId]
        );

        return $total > 0;
    }

    /**
     * Date demandée au format AAAA-MM-JJ ; aujourd'hui si elle manque ou est invalide.
     *
     * @param mixed $valeur
     */
    private function dateDemandee($valeur): string
    {
        if (is_string($valeur)) {
            $valeur = trim($valeur);
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

            if ($date !== false && $date->format('Y-m-d') === $valeur) {
                return $valeur;
            }
        }

        return (new DateTimeImmutable('now'))->format('Y-m-d');
    }

    private function dateEnFrancais(string $date): string
    {
        $jour = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($jour === false) {
            return $date;
        }

        $mois = [
            1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
            'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
        ];

        return $jour->format('j') . ' ' . $mois[(int) $jour->format('n')] . ' ' . $jour->format('Y');
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors
     */
    private function afficher(string $date, array $values, array $errors): void
    {
        $creneaux = $this->creneaux($date);

        $libres = 0;

        foreach ($creneaux as $creneau) {
            if ($creneau['libre']) {
                $libres++;
            }
        }

        $this->app->render('consultations/rendez_vous', [
            'date' => $date,
            'dateLisible' => $this->dateEnFrancais($date),
            'creneaux' => $creneaux,
            'creneauxLibres' => $libres,
            'animaux' => $this->db->fetchAll(
                'SELECT a.id, a.nom, a.espece, p.nom AS proprietaire_nom, p.prenom AS proprietaire_prenom'
                . ' FROM animaux a INNER JOIN proprietaires p ON p.id = a.proprietaire_id'
                . ' WHERE a.deleted_at IS NULL'
                . ' ORDER BY a.nom, a.id'
            ),
            'values' => $values,
            'errors' => $errors,
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * @param mixed $valeur
     */
    private function chaine($valeur): string
    {
        return is_scalar($valeur) ? (string) $valeur : '';
    }

    private function parseDate(string $valeur): ?DateTimeImmutable
    {
        $candidat = str_replace('T', ' ', trim($valeur));

        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $candidat);

            if ($date !== false) {
                return $date;
            }
        }

        return null;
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
