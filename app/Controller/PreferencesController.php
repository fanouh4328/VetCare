<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

/**
 * Préférences de l'utilisateur connecté : langue et notifications.
 *
 * Les préférences sont enregistrées en base : elles suivent le compte d'un
 * navigateur à l'autre.
 */
class PreferencesController
{
    /** Langues proposées dans le formulaire. */
    private const LANGUES = ['fr', 'mg', 'en', 'es'];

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
     * Formulaire des préférences.
     */
    public function index(): void
    {
        $this->app->render('preferences/index', [
            'langue' => $this->langueActuelle(),
            'notifications' => $this->notificationsActuelles(),
            'csrfToken' => $this->newCsrfToken(),
            'flash' => $this->consumeFlash(),
        ]);
    }

    /**
     * Enregistre les préférences du formulaire.
     */
    public function enregistrer(): void
    {
        $data = $this->app->request()->data;

        if (!$this->csrfIsValid($data->csrf_token ?? null)) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $identifiant = $this->utilisateurId();

        if ($identifiant === null) {
            $this->app->halt(403, 'Requête invalide.');
            return;
        }

        $langue = (string) ($data->langue ?? 'fr');

        if (!in_array($langue, self::LANGUES, true)) {
            $langue = 'fr';
        }

        $notifications = (string) ($data->notifications ?? '0') === '1' ? 1 : 0;

        $this->db->runQuery(
            'INSERT INTO preferences_utilisateur (utilisateur_id, langue, notifications, date_modification)'
            . ' VALUES (?, ?, ?, ?)'
            . ' ON CONFLICT(utilisateur_id) DO UPDATE SET'
            . ' langue = excluded.langue,'
            . ' notifications = excluded.notifications,'
            . ' date_modification = excluded.date_modification',
            [$identifiant, $langue, $notifications, date('Y-m-d H:i:s')]
        );

        // La session porte aussi la langue : le menu change tout de suite.
        $utilisateur = $this->session->get('utilisateur');

        if (is_array($utilisateur)) {
            $utilisateur['langue'] = $langue;
            $this->session->set('utilisateur', $utilisateur);
        }

        $this->setFlash('success', 'Préférences enregistrées.');

        $this->app->redirect('/preferences');
    }

    private function langueActuelle(): string
    {
        $identifiant = $this->utilisateurId();

        // La base fait foi : la préférence suit le compte, pas le navigateur.
        if ($identifiant !== null) {
            $langue = $this->db->fetchField(
                'SELECT langue FROM preferences_utilisateur WHERE utilisateur_id = ?',
                [$identifiant]
            );

            if (is_string($langue) && in_array($langue, self::LANGUES, true)) {
                return $langue;
            }
        }

        $utilisateur = $this->session->get('utilisateur');
        $langue = is_array($utilisateur) ? ($utilisateur['langue'] ?? 'fr') : 'fr';

        return is_string($langue) && in_array($langue, self::LANGUES, true) ? $langue : 'fr';
    }

    private function notificationsActuelles(): bool
    {
        $identifiant = $this->utilisateurId();

        if ($identifiant === null) {
            return true;
        }

        $valeur = $this->db->fetchField(
            'SELECT notifications FROM preferences_utilisateur WHERE utilisateur_id = ?',
            [$identifiant]
        );

        // Aucune ligne : les notifications sont actives par défaut.
        return $valeur === null ? true : (int) $valeur === 1;
    }

    private function utilisateurId(): ?int
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur) || !isset($utilisateur['id'])) {
            return null;
        }

        return (int) $utilisateur['id'];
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
