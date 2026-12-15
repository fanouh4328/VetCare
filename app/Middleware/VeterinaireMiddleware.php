<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * Accès réservé au vétérinaire (et à l'administrateur) : création,
 * modification, suppression des consultations et prescriptions.
 * Le secrétaire est explicitement refusé.
 */
class VeterinaireMiddleware extends RoleMiddleware
{
    /** @param array<string, mixed> $params */
    public function before(array $params): bool
    {
        return $this->authorize(['veterinaire', 'gestionnaire', 'administrateur']);
    }
}
