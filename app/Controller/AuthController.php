<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Journal;
use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;

class AuthController
{
    /** Langues proposées sur la page de connexion. */
    private const LANGUES = ['fr', 'mg', 'en', 'es'];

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
    $csrfToken = bin2hex(random_bytes(32));

    $this->session->set('csrf_token', $csrfToken);

    $this->app->render('auth/login', [
        'csrfToken' => $csrfToken,
        'langue' => 'fr',
    ]);
}

public function login(): void
{
    $request = $this->app->request();

    $formData = $request->data->getData();
    $csrfToken = $formData['csrf_token'] ?? null;
    $sessionToken = $this->session->get('csrf_token');

    if (!$csrfToken || !$sessionToken || !hash_equals($sessionToken, $csrfToken)) {
        $this->app->halt(403, 'Requête invalide.');
        return;
    }

    $email = trim((string) ($formData['email'] ?? ''));
    $motDePasse = (string) ($formData['mot_de_passe'] ?? '');
    $langueChoisie = $this->langueValide($formData['langue'] ?? null);

    $utilisateur = $this->db->fetchRow(
        'SELECT * FROM utilisateurs WHERE email = ?',
        [$email]
    );

    $donneesUtilisateur = $utilisateur?->getData() ?? [];

    if (!$utilisateur || !password_verify($motDePasse, (string) ($donneesUtilisateur['mot_de_passe'] ?? ''))) {
        $utilisateurId = (int) ($donneesUtilisateur['id'] ?? 0);

        Journal::noter(
            $this->db,
            $utilisateurId > 0 ? $utilisateurId : null,
            Journal::ACTION_CONNEXION_ECHEC,
            'utilisateur',
            $utilisateurId > 0 ? $utilisateurId : 0,
            'Tentative de connexion échouée pour ' . $email
        );

        $this->app->render('auth/login', [
            'csrfToken' => $sessionToken,
            'error' => 'Email ou mot de passe incorrect.',
            'langue' => $langueChoisie ?? 'fr',
        ]);
        return;
    }

    $this->session->regenerate();

    $identifiant = (int) ($donneesUtilisateur['id'] ?? 0);

    // Langue choisie sur la page de connexion ; sinon celle du compte.
    $langue = $langueChoisie ?? $this->langueUtilisateur($identifiant);
    $this->enregistrerLangue($identifiant, $langue);

    $this->session->set('utilisateur', [
        'id' => $donneesUtilisateur['id'],
        'nom' => $donneesUtilisateur['nom'],
        'prenom' => $donneesUtilisateur['prenom'],
        'role' => $donneesUtilisateur['role'],
        'photo' => $donneesUtilisateur['photo'] ?? null,
        'langue' => $langue,
    ]);

   $this->session->set('csrf_token', bin2hex(random_bytes(32)));

    Journal::noter(
        $this->db,
        $identifiant,
        Journal::ACTION_CONNEXION,
        'utilisateur',
        $identifiant,
        'Connexion réussie'
    );

    $this->app->redirect('/');
}

/**
 * Langue reçue du formulaire, si elle fait partie des langues proposées.
 *
 * @param mixed $valeur
 */
private function langueValide($valeur): ?string
{
    return is_string($valeur) && in_array($valeur, self::LANGUES, true) ? $valeur : null;
}

/**
 * Enregistre la langue choisie, sans toucher aux notifications.
 */
private function enregistrerLangue(int $identifiant, string $langue): void
{
    $this->db->runQuery(
        'INSERT INTO preferences_utilisateur (utilisateur_id, langue, date_modification)'
        . ' VALUES (?, ?, ?)'
        . ' ON CONFLICT(utilisateur_id) DO UPDATE SET'
        . ' langue = excluded.langue, date_modification = excluded.date_modification',
        [$identifiant, $langue, date('Y-m-d H:i:s')]
    );
}

/**
 * Langue enregistrée dans les préférences, "fr" par défaut.
 */
private function langueUtilisateur(int $identifiant): string
{
    $langue = $this->db->fetchField(
        'SELECT langue FROM preferences_utilisateur WHERE utilisateur_id = ?',
        [$identifiant]
    );

    return is_string($langue) && $langue !== '' ? $langue : 'fr';
}

public function logout(): void
{
    $request = $this->app->request();

    $formData = $request->data->getData();
    $csrfToken = $formData['csrf_token'] ?? null;
    $sessionToken = $this->session->get('csrf_token');

    if (!$csrfToken || !$sessionToken || !hash_equals($sessionToken, $csrfToken)) {
        $this->app->halt(403, 'Requête invalide.');
        return;
    }

    $utilisateur = $this->session->get('utilisateur');

    if (is_array($utilisateur) && isset($utilisateur['id']) && is_numeric($utilisateur['id'])) {
        $identifiant = (int) $utilisateur['id'];
        Journal::noter(
            $this->db,
            $identifiant,
            Journal::ACTION_DECONNEXION,
            'utilisateur',
            $identifiant,
            'Déconnexion'
        );
    }

    $this->session->clear();
    $this->session->regenerate();
    $this->session->commit();

    $this->app->redirect('/login');
}
}

