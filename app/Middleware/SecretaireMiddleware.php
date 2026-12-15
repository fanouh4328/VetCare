<?php

declare(strict_types=1);

namespace App\Middleware;

class SecretaireMiddleware extends RoleMiddleware
{
    /** @param array<string, mixed> $params */
    public function before(array $params): bool
    {
        // Le vétérinaire (rôle historique « veterinaire ») n'a pas accès à la
        // facturation ni à l'espace secrétariat, même s'il est normalisé en
        // « gestionnaire » pour les autres modules.
        if ($this->roleBrut() === 'veterinaire') {
            $this->refuserAcces();
            return false;
        }

        return $this->authorize(['secretaire', 'gestionnaire', 'administrateur']);
    }
}