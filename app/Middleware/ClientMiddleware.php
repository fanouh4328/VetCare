<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * Accès réservé à l'espace client (rôle « client »).
 */
class ClientMiddleware extends RoleMiddleware
{
    /** @param array<string, mixed> $params */
    public function before(array $params): bool
    {
        return $this->authorize(['client']);
    }
}
