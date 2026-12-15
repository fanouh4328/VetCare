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

    /** @param list<string> $rolesAutorises */
    public function authorize(array $rolesAutorises): bool
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!$utilisateur) {
            $this->app->redirect('/login');
            return false;
        }

        $role = $this->normalizeRole($utilisateur['role'] ?? '');

        $rolesAutorises = array_map(
            fn ($roleAutorise) => $this->normalizeRole($roleAutorise),
            $rolesAutorises
        );

        if (in_array($role, $rolesAutorises, true)) {
            return true;
        }

        // Le rôle est valide mais insuffisant : on refuse explicitement.
        $this->refuserAcces();

        return false;
    }

    /**
     * Rôle enregistré en session, sans correspondance (ex. « veterinaire »).
     */
    protected function roleBrut(): string
    {
        $utilisateur = $this->session->get('utilisateur');

        if (!is_array($utilisateur)) {
            return '';
        }

        return strtolower(trim((string) ($utilisateur['role'] ?? '')));
    }

    protected function refuserAcces(): void
    {
        $this->app->halt(403, 'Accès non autorisé.');
    }

    private function normalizeRole(string $role): string
    {
        $role = strtolower(trim($role));

        $correspondances = [
            'veterinaire' => 'gestionnaire',
            'admin' => 'administrateur',
        ];

        return $correspondances[$role] ?? $role;
    }
}
