<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Journal;
use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;

class AuthController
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
    $csrfToken = bin2hex(random_bytes(32));

    $this->session->set('csrf_token', $csrfToken);

    $this->app->render('auth/login', [
        'csrfToken' => $csrfToken,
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

    $utilisateur = $this->db->fetchRow(
        'SELECT * FROM utilisateurs WHERE email = ?',
        [$email]
    );

    $donneesUtilisateur = $utilisateur?->getData() ?? [];

    if (!$utilisateur || !password_verify($motDePasse, (string) ($donneesUtilisateur['mot_de_passe'] ?? ''))) {
        $this->app->render('auth/login', [
            'csrfToken' => $sessionToken,
            'error' => 'Email ou mot de passe incorrect.',
        ]);
        return;
    }

    $this->session->regenerate();

    $this->session->set('utilisateur', [
        'id' => $donneesUtilisateur['id'],
        'nom' => $donneesUtilisateur['nom'],
        'prenom' => $donneesUtilisateur['prenom'],
        'role' => $donneesUtilisateur['role'],
        'photo' => $donneesUtilisateur['photo'] ?? null,
    ]);

   $this->session->set('csrf_token', bin2hex(random_bytes(32)));

    $identifiant = (int) ($donneesUtilisateur['id'] ?? 0);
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

