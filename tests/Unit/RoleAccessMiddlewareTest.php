<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\GestionnaireMiddleware;
use App\Middleware\AdministrateurMiddleware;
use App\Middleware\SecretaireMiddleware;
use App\Middleware\VeterinaireMiddleware;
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

    public function testSecretaireAllowsSecretaire(): void
    {
        $middleware = $this->createMiddleware(
            SecretaireMiddleware::class,
            'secretaire'
        );

        $this->assertTrue($middleware->before([]));
    }

    public function testSecretaireAllowsGestionnaire(): void
    {
        $middleware = $this->createMiddleware(
            SecretaireMiddleware::class,
            'gestionnaire'
        );

        $this->assertTrue($middleware->before([]));
    }

    public function testSecretaireAllowsAdministrateur(): void
    {
        $middleware = $this->createMiddleware(
            SecretaireMiddleware::class,
            'admin'
        );

        $this->assertTrue($middleware->before([]));
    }

    public function testVeterinaireAllowsAdministrateur(): void
    {
        $middleware = $this->createMiddleware(
            VeterinaireMiddleware::class,
            'admin'
        );

        $this->assertTrue($middleware->before([]));
    }

    public function testSecretaireRejectsVeterinaire(): void
    {
        $middleware = $this->createMiddleware(
            SecretaireMiddleware::class,
            'veterinaire'
        );

        $this->assertFalse($middleware->before([]));
    }

    public function testSecretaireRejectsUtilisateur(): void
    {
        $middleware = $this->createMiddleware(
            SecretaireMiddleware::class,
            'utilisateur'
        );

        $this->assertFalse($middleware->before([]));
    }

    public function testVeterinaireAllowsVeterinaire(): void
    {
        $middleware = $this->createMiddleware(
            VeterinaireMiddleware::class,
            'veterinaire'
        );

        $this->assertTrue($middleware->before([]));
    }

    public function testVeterinaireRejectsSecretaire(): void
    {
        $middleware = $this->createMiddleware(
            VeterinaireMiddleware::class,
            'secretaire'
        );

        $this->assertFalse($middleware->before([]));
    }

    /**
     * @param class-string<GestionnaireMiddleware|AdministrateurMiddleware|SecretaireMiddleware|VeterinaireMiddleware> $class
     * @return GestionnaireMiddleware|AdministrateurMiddleware|SecretaireMiddleware|VeterinaireMiddleware
     */
    private function createMiddleware(
        string $class,
        string $role
    ): GestionnaireMiddleware|AdministrateurMiddleware|SecretaireMiddleware|VeterinaireMiddleware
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
