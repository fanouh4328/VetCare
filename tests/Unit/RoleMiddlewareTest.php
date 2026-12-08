<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\RoleMiddleware;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class RoleMiddlewareTest extends TestCase
{
    public function testAllowsAuthorizedRole(): void
    {
        $app = $this->createMock(Engine::class);
        $session = new Session(['test_mode' => true]);

        $session->set('utilisateur', [
            'id' => 1,
            'role' => 'admin',
        ]);

        $middleware = new RoleMiddleware($app, $session);

        $result = $middleware->before([
            'roles' => ['admin', 'veterinaire'],
        ]);

        $this->assertTrue($result);
    }

    public function testRejectsUnauthorizedRole(): void
    {
        $app = $this->createMock(Engine::class);
        $session = new Session(['test_mode' => true]);

        $session->set('utilisateur', [
            'id' => 2,
            'role' => 'veterinaire',
        ]);

        $middleware = new RoleMiddleware($app, $session);

        $result = $middleware->before([
            'roles' => ['admin'],
        ]);

        $this->assertFalse($result);
    }
}