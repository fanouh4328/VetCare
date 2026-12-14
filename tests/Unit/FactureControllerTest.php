<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\FactureController;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class FactureControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testIndexRendersTheFactures(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('factures/index', $this->callback(static function (array $data): bool {
                return isset($data['factures']) && is_array($data['factures'])
                    && is_string($data['csrfToken']);
            }));

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->index();
    }

    public function testCreateRendersTheFormWithConsultations(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $request = new Request();
        $request->query = new Collection([]);
        $app->method('request')->willReturn($request);

        $app->expects($this->once())
            ->method('render')
            ->with('factures/create', $this->callback(static function (array $data): bool {
                return isset($data['consultations']) && is_array($data['consultations'])
                    && $data['consultations'] !== []
                    && is_string($data['csrfToken']);
            }));

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->create();
    }

    public function testStoreCreatesAFactureWithALine(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'consultation_id' => '1',
            'proprietaire_id' => '',
            'description' => ['Consultation vétérinaire'],
            'quantite' => ['2'],
            'prix_unitaire' => ['500'],
            'statut' => 'brouillon',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with($this->stringStartsWith('/factures/'));

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->store();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM factures');
        $this->assertSame(1, $count);

        $total = (float) $db->fetchField('SELECT total FROM factures');
        $this->assertSame(1000.0, $total);

        $lignes = (int) $db->fetchField('SELECT COUNT(*) FROM lignes_facture');
        $this->assertSame(1, $lignes);
    }

    public function testStoreRejectsAnInvalidCsrfToken(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'mauvais-token',
            'description' => 'Test',
            'quantite' => '1',
            'prix_unitaire' => '100',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->store();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM factures');
        $this->assertSame(0, $count);
    }

    public function testShowRendersTheFactureWithItsLines(): void
    {
        $db = $this->createVetCareDatabase();
        $db->runQuery(
            "INSERT INTO factures (numero, consultation_id, proprietaire_id, total, statut) VALUES ('FAC-001', 1, 1, 500, 'brouillon')"
        );
        $factureId = (int) $db->lastInsertId();
        $db->runQuery(
            'INSERT INTO lignes_facture (facture_id, description, quantite, prix_unitaire, total) VALUES (?, ?, ?, ?, ?)',
            [$factureId, 'Consultation', 1, 500, 500]
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('factures/show', $this->callback(static function (array $data): bool {
                return $data['facture'] instanceof Collection
                    && is_array($data['lignes'])
                    && count($data['lignes']) === 1;
            }));

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->show((string) $factureId);
    }

    public function testShowHaltsWith404WhenTheFactureDoesNotExist(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->never())->method('render');
        $app->expects($this->once())
            ->method('halt')
            ->with(404, $this->anything());

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->show('999');
    }

    private function mockSession(string $csrfToken): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) use ($csrfToken) {
                if ($key === 'csrf_token') {
                    return $csrfToken;
                }

                return null;
            }
        );
        $session->method('set')->willReturnSelf();
        $session->method('delete')->willReturnSelf();

        return $session;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function requestWith(array $data): Request
    {
        $request = new Request();
        $request->data = new Collection($data);

        return $request;
    }
}
