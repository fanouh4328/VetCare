<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\GestionnaireMiddleware;
use App\Middleware\AdministrateurMiddleware;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class RoleAccessMiddlewareTest extends TestCase
{
    public function testGestionnaireAllowsVeterinaire(): void
    {
        $middleware = $this->createMiddleware(
            GestionnaireMiddleware::class,
            'veterinaire'
        );

        $this->assertTrue($middleware->before([]));
    }

    public function testGestionnaireAllowsAdministrateur(): void
    {
        $middleware = $this->createMiddleware(
            GestionnaireMiddleware::class,
            'admin'
        );

        $this->assertTrue($middleware->before([]));
    }

    public function testAdministrateurRejectsVeterinaire(): void
    {
        $middleware = $this->createMiddleware(
            AdministrateurMiddleware::class,
            'veterinaire'
        );

        $this->assertFalse($middleware->before([]));
    }

    public function testAdministrateurAllowsAdmin(): void
    {
        $middleware = $this->createMiddleware(
            AdministrateurMiddleware::class,
            'admin'
        );

        $this->assertTrue($middleware->before([]));
    }

    public function testGestionnaireRejectsUtilisateur(): void
    {
        $middleware = $this->createMiddleware(
            GestionnaireMiddleware::class,
            'utilisateur'
        );

        $this->assertFalse($middleware->before([]));
    }

    /**
     * @param class-string<GestionnaireMiddleware|AdministrateurMiddleware> $class
     * @return GestionnaireMiddleware|AdministrateurMiddleware
     */
    private function createMiddleware(
        string $class,
        string $role
    ): GestionnaireMiddleware|AdministrateurMiddleware
    {
        $app = $this->createMock(Engine::class);
        $session = new Session(['test_mode' => true]);

        $session->set('utilisateur', [
            'id' => 1,
            'role' => $role,
        ]);

        return new $class($app, $session);
    }
}
