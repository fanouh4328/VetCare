<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CorbeilleController;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class CorbeilleControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testIndexDefaultsToTrashedAnimals(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'UPDATE animaux SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->createApp([]);

        $app->expects($this->once())
            ->method('render')
            ->with('corbeille/index', $this->callback(static function (array $data): bool {
                if (count($data['lignes']) !== 1) {
                    return false;
                }

                $ligne = $data['lignes'][0];

                return $data['type'] === 'animaux'
                    && $ligne instanceof Collection
                    && $ligne->getData()['nom'] === 'Milo'
                    && $ligne->getData()['proprietaire_nom'] === 'Rakoto'
                    && $data['estAdmin'] === false
                    && strlen($data['csrfToken']) === 64;
            }));

        $controller = new CorbeilleController($app, $db, $this->mockSession('veterinaire'));
        $controller->index();
    }

    public function testIndexListsTrashedOwners(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'INSERT INTO proprietaires (nom, prenom, deleted_at) VALUES (?, ?, ?)',
            ['Zafy', 'Andry', '2026-12-17 10:00:00']
        );

        $app = $this->createApp(['type' => 'proprietaires']);

        $app->expects($this->once())
            ->method('render')
            ->with('corbeille/index', $this->callback(static function (array $data): bool {
                return $data['type'] === 'proprietaires'
                    && count($data['lignes']) === 1
                    && $data['lignes'][0]->getData()['nom'] === 'Zafy';
            }));

        $controller = new CorbeilleController($app, $db, $this->mockSession('veterinaire'));
        $controller->index();
    }

    public function testIndexListsTrashedMedicamentsAndFlagsTheAdmin(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db);

        $db->runQuery(
            'UPDATE medicaments SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->createApp(['type' => 'medicaments']);

        $app->expects($this->once())
            ->method('render')
            ->with('corbeille/index', $this->callback(static function (array $data): bool {
                return $data['type'] === 'medicaments'
                    && count($data['lignes']) === 1
                    && $data['lignes'][0]->getData()['nom'] === 'Paracétamol'
                    && $data['estAdmin'] === true;
            }));

        $controller = new CorbeilleController($app, $db, $this->mockSession('administrateur'));
        $controller->index();
    }

    public function testIndexFallsBackToAnimalsForAnUnknownType(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp(['type' => 'inconnu']);

        $app->expects($this->once())
            ->method('render')
            ->with('corbeille/index', $this->callback(static function (array $data): bool {
                return $data['type'] === 'animaux' && $data['lignes'] === [];
            }));

        $controller = new CorbeilleController($app, $db, $this->mockSession('veterinaire'));
        $controller->index();
    }

    /**
     * @param array<string, mixed> $query
     * @return Engine&MockObject
     */
    private function createApp(array $query): Engine
    {
        $request = new Request();
        $request->query = new Collection($query);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'halt', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($request);

        return $app;
    }

    /**
     * @return Session&MockObject
     */
    private function mockSession(string $role): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) use ($role) {
                if ($key === 'utilisateur') {
                    return ['id' => 1, 'nom' => 'Rakoto', 'prenom' => 'Jean', 'role' => $role];
                }

                return null;
            }
        );
        $session->method('set')->willReturnSelf();
        $session->method('delete')->willReturnSelf();

        return $session;
    }
}
