<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class RoleMiddleware
{
    private Engine $app;
    private Session $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function before(array $params): bool
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!$utilisateur) {
            $this->app->redirect('/login');
            return false;
        }

        $rolesAutorises = $params['roles'] ?? [];
        $role = $utilisateur['role'] ?? '';

        if (!in_array($role, $rolesAutorises, true)) {
            return false;
        }

        return true;
    }
}