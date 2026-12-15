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

        $app->method('request')->willReturn($this->requestWithQuery([]));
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

        $db->runQuery(
            'INSERT INTO paiements (facture_id, montant, utilisateur_id) VALUES (?, ?, ?)',
            [$factureId, 200, 1]
        );

        $app->expects($this->once())
            ->method('render')
            ->with('factures/show', $this->callback(static function (array $data): bool {
                return $data['facture'] instanceof Collection
                    && is_array($data['lignes'])
                    && count($data['lignes']) === 1
                    && is_array($data['paiements'])
                    && count($data['paiements']) === 1
                    && (float) $data['montantPaye'] === 200.0
                    && (float) $data['resteAPayer'] === 300.0;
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

    public function testAjouterPaiementPartielMetAJourLeStatut(): void
    {
        $db = $this->createVetCareDatabase();
        $db->runQuery(
            "INSERT INTO factures (numero, consultation_id, proprietaire_id, total, statut) VALUES ('FAC-001', 1, 1, 1000, 'brouillon')"
        );
        $factureId = (int) $db->lastInsertId();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'montant' => '400',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/factures/' . $factureId);

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->ajouterPaiement((string) $factureId);

        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM paiements'));
        $this->assertSame(400.0, (float) $db->fetchField('SELECT montant FROM paiements'));
        $this->assertSame(
            'partielle',
            $db->fetchField('SELECT statut FROM factures WHERE id = ?', [$factureId])
        );
    }

    public function testAjouterPaiementCompletMarqueLaFacturePayee(): void
    {
        $db = $this->createVetCareDatabase();
        $db->runQuery(
            "INSERT INTO factures (numero, consultation_id, proprietaire_id, total, statut) VALUES ('FAC-001', 1, 1, 500, 'brouillon')"
        );
        $factureId = (int) $db->lastInsertId();
        $db->runQuery(
            'INSERT INTO paiements (facture_id, montant, utilisateur_id) VALUES (?, ?, ?)',
            [$factureId, 200, 1]
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'montant' => '300',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/factures/' . $factureId);

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->ajouterPaiement((string) $factureId);

        $this->assertSame(2, (int) $db->fetchField('SELECT COUNT(*) FROM paiements'));
        $this->assertSame(
            'payee',
            $db->fetchField('SELECT statut FROM factures WHERE id = ?', [$factureId])
        );
    }

    public function testAjouterPaiementRefuseUnMontantSuperieurAuReste(): void
    {
        $db = $this->createVetCareDatabase();
        $db->runQuery(
            "INSERT INTO factures (numero, consultation_id, proprietaire_id, total, statut) VALUES ('FAC-001', 1, 1, 500, 'brouillon')"
        );
        $factureId = (int) $db->lastInsertId();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'montant' => '700',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/factures/' . $factureId);

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->ajouterPaiement((string) $factureId);

        $this->assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM paiements'));
        $this->assertSame(
            'brouillon',
            $db->fetchField('SELECT statut FROM factures WHERE id = ?', [$factureId])
        );
    }

    public function testAjouterPaiementRejetteUnJetonCsrfInvalide(): void
    {
        $db = $this->createVetCareDatabase();
        $db->runQuery(
            "INSERT INTO factures (numero, consultation_id, proprietaire_id, total, statut) VALUES ('FAC-001', 1, 1, 500, 'brouillon')"
        );
        $factureId = (int) $db->lastInsertId();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'mauvais-token',
            'montant' => '100',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->ajouterPaiement((string) $factureId);

        $this->assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM paiements'));
    }

    public function testStoreUsesSimpleSequentialNumbers(): void
    {
        $db = $this->createVetCareDatabase();
        $db->runQuery(
            "INSERT INTO factures (numero, consultation_id, proprietaire_id, total, statut) VALUES ('1', 1, 1, 500, 'brouillon')"
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'description' => ['Sachet'],
            'quantite' => ['1'],
            'prix_unitaire' => ['200'],
            'statut' => 'brouillon',
            'mode_paiement' => 'especes',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with($this->stringStartsWith('/factures/'));

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->store();

        $numero = $db->fetchField('SELECT numero FROM factures WHERE id = 2');
        $this->assertSame('2', $numero);
    }

    public function testUpdateReplacesLinesAndSavesPaymentMode(): void
    {
        $db = $this->createVetCareDatabase();
        $db->runQuery(
            "INSERT INTO factures (numero, consultation_id, proprietaire_id, total, statut, mode_paiement) VALUES ('1', 1, 1, 500, 'brouillon', 'especes')"
        );
        $factureId = (int) $db->lastInsertId();
        $db->runQuery(
            'INSERT INTO lignes_facture (facture_id, description, quantite, prix_unitaire, total) VALUES (?, ?, ?, ?, ?)',
            [$factureId, 'Ancienne ligne', 1, 500, 500]
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'consultation_id' => '1',
            'proprietaire_id' => '1',
            'description' => ['Sachet', 'Consultation'],
            'quantite' => ['2', '1'],
            'prix_unitaire' => ['100', '500'],
            'statut' => 'brouillon',
            'mode_paiement' => 'mobile_money',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/factures/' . $factureId);

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->update((string) $factureId);

        $this->assertSame(2, (int) $db->fetchField('SELECT COUNT(*) FROM lignes_facture WHERE facture_id = ?', [$factureId]));
        $this->assertSame(700.0, (float) $db->fetchField('SELECT total FROM factures WHERE id = ?', [$factureId]));
        $this->assertSame('mobile_money', $db->fetchField('SELECT mode_paiement FROM factures WHERE id = ?', [$factureId]));
    }

    public function testAjouterPaiementEnregistreLeModeDePaiement(): void
    {
        $db = $this->createVetCareDatabase();
        $db->runQuery(
            "INSERT INTO factures (numero, consultation_id, proprietaire_id, total, statut, mode_paiement) VALUES ('1', 1, 1, 1000, 'brouillon', 'especes')"
        );
        $factureId = (int) $db->lastInsertId();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'montant' => '1000',
            'mode_paiement' => 'mobile_money',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/factures/' . $factureId);

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->ajouterPaiement((string) $factureId);

        $this->assertSame('mobile_money', $db->fetchField('SELECT mode_paiement FROM paiements'));
        $this->assertSame('mobile_money', $db->fetchField('SELECT mode_paiement FROM factures WHERE id = ?', [$factureId]));
        $this->assertSame('payee', $db->fetchField('SELECT statut FROM factures WHERE id = ?', [$factureId]));
    }

    public function testPaiementsPageListsPaymentsByMode(): void
    {
        $db = $this->createVetCareDatabase();
        $db->runQuery(
            "INSERT INTO factures (numero, consultation_id, proprietaire_id, total, statut) VALUES ('1', 1, 1, 1000, 'partielle')"
        );
        $db->runQuery(
            "INSERT INTO paiements (facture_id, montant, mode_paiement, utilisateur_id) VALUES (1, 400, 'especes', 1)"
        );
        $db->runQuery(
            "INSERT INTO paiements (facture_id, montant, mode_paiement, utilisateur_id) VALUES (1, 300, 'carte', 1)"
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWithQuery([]));
        $app->expects($this->once())
            ->method('render')
            ->with('factures/paiements', $this->callback(static function (array $data): bool {
                return count($data['paiements']) === 2
                    && $data['totauxParMode']['especes']['total'] === 400.0
                    && $data['totauxParMode']['carte']['total'] === 300.0
                    && (float) $data['totalGeneral'] === 700.0;
            }));

        $controller = new FactureController($app, $db, $this->mockSession('token'));
        $controller->paiements();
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

    /**
     * @param array<string, mixed> $query
     */
    private function requestWithQuery(array $query): Request
    {
        $request = new Request();
        $request->query = new Collection($query);

        return $request;
    }
}
