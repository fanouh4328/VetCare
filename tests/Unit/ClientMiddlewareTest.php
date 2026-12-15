<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\ClientMiddleware;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class ClientMiddlewareTest extends TestCase
{
    public function testClientIsAllowed(): void
    {
        $middleware = $this->createMiddleware('client');

        $this->assertTrue($middleware->before([]));
    }

    public function testVeterinaireIsRejected(): void
    {
        $middleware = $this->createMiddleware('veterinaire');

        $this->assertFalse($middleware->before([]));
    }

    private function createMiddleware(string $role): ClientMiddleware
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $session->method('get')->willReturn(['id' => 1, 'role' => $role]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt', 'redirect'])
            ->getMock();

        return new ClientMiddleware($app, $session);
    }
}
