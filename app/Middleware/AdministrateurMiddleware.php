<?php

declare(strict_types=1);

namespace App\Middleware;

class AdministrateurMiddleware extends RoleMiddleware
{
    /** @param array<string, mixed> $params */
    public function before(array $params): bool
    {
        return $this->authorize(['administrateur']);
    }
}
