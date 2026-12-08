<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;

class AuthController
{
    private $app;
    private $db;
    private $session;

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

    $csrfToken = $request->data->csrf_token;
    $sessionToken = $this->session->get('csrf_token');

    if (!$csrfToken || !$sessionToken || !hash_equals($sessionToken, $csrfToken)) {
        $this->app->halt(403, 'Requête invalide.');
        return;
    }

    $email = trim($request->data->email ?? '');
    $motDePasse = $request->data->mot_de_passe ?? '';

    $utilisateur = $this->db->fetchRow(
        'SELECT * FROM utilisateurs WHERE email = ?',
        [$email]
    );

    if (!$utilisateur || !password_verify($motDePasse, $utilisateur->mot_de_passe)) {
        $this->app->render('auth/login', [
            'csrfToken' => $sessionToken,
            'error' => 'Email ou mot de passe incorrect.',
        ]);
        return;
    }

    $this->session->regenerate();

    $this->session->set('utilisateur', [
        'id' => $utilisateur->id,
        'nom' => $utilisateur->nom,
        'prenom' => $utilisateur->prenom,
        'role' => $utilisateur->role,
    ]);

   $this->session->set('csrf_token', bin2hex(random_bytes(32)));

    $this->app->redirect('/');
}

public function logout(): void
{
    $request = $this->app->request();

    $csrfToken = $request->data->csrf_token;
    $sessionToken = $this->session->get('csrf_token');

    if (!$csrfToken || !$sessionToken || !hash_equals($sessionToken, $csrfToken)) {
        $this->app->halt(403, 'Requête invalide.');
        return;
    }

    $this->session->clear();
    $this->session->regenerate();
    $this->session->commit();

    $this->app->redirect('/login');
}
}

