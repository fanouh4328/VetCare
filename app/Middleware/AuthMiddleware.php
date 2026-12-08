<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AuthMiddleware
{
    private $app;
    private $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function before(array $params): void
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!$utilisateur) {
            $this->app->redirect('/login');
            return;
        }
    }
}
