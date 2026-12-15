<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\SecretaireController;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class SecretaireControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testTableauBordRendersDashboardData(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db, 'Amoxicilline', 2, 5, 1500.0);
        $this->addConsultation(
            $db,
            1,
            1,
            date('Y-m-d') . ' 09:00:00',
            'Contrôle général',
            'en_attente'
        );
        $db->runQuery(
            "UPDATE consultations SET rappel_date = ?, remarque = 'Retour dans 1 mois'",
            [date('Y-m-d', strtotime('+30 days'))]
        );
        $db->runQuery(
            "INSERT INTO factures (numero, consultation_id, proprietaire_id, total, statut) VALUES ('FAC-001', 1, 1, 1000, 'brouillon')"
        );
        $factureId = (int) $db->lastInsertId();
        $db->runQuery(
            'INSERT INTO paiements (facture_id, montant, utilisateur_id) VALUES (?, ?, ?)',
            [$factureId, 400, 1]
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('secretaire/tableau_bord', $this->callback(static function (array $data): bool {
                return $data['rdvAujourdhui'] === 1
                    && $data['enAttente'] === 1
                    && $data['clients'] === 1
                    && $data['animaux'] === 1
                    && $data['facturesImpayees'] === 1
                    && (float) $data['resteAEncaisser'] === 600.0
                    && count($data['rdvJour']) === 1
                    && count($data['facturesAEncaisser']) === 1
                    && count($data['stockBas']) === 1
                    && count($data['rappels']) === 1
                    && isset($data['statuts'])
                    && is_string($data['csrfToken']);
            }));

        $controller = new SecretaireController(
            $app,
            $db,
            $this->mockSession('token', ['id' => 2, 'role' => 'secretaire'])
        );
        $controller->tableauBord();
    }

    public function testClientsRendersAndFiltersTheList(): void
    {
        $db = $this->createVetCareDatabase();
        $db->runQuery(
            "INSERT INTO proprietaires (nom, prenom, telephone, email, adresse) VALUES ('Rabe', 'Sophie', '0340000002', 'sophie@test.com', 'Antananarivo')"
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $request = new Request();
        $request->query = new Collection(['q' => 'Sophie']);
        $app->method('request')->willReturn($request);

        $app->expects($this->once())
            ->method('render')
            ->with('secretaire/clients', $this->callback(static function (array $data): bool {
                return count($data['clients']) === 1
                    && $data['clients'][0]['nom'] === 'Rabe'
                    && $data['recherche'] === 'Sophie'
                    && is_string($data['csrfToken']);
            }));

        $controller = new SecretaireController(
            $app,
            $db,
            $this->mockSession('token', ['id' => 2, 'role' => 'secretaire'])
        );
        $controller->clients();
    }

    public function testMouvementsStockRendersAndFiltersTheHistory(): void
    {
        $db = $this->createVetCareDatabase();
        $medicamentId = $this->addMedicament($db);
        $this->addMouvementStock($db, $medicamentId, 1, 'entree', 5);
        $this->addMouvementStock($db, $medicamentId, 1, 'sortie', 2);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $request = new Request();
        $request->query = new Collection(['medicament_id' => (string) $medicamentId, 'type' => 'entree']);
        $app->method('request')->willReturn($request);

        $app->expects($this->once())
            ->method('render')
            ->with('secretaire/mouvements_stock', $this->callback(static function (array $data): bool {
                return count($data['mouvements']) === 1
                    && $data['mouvements'][0]['type'] === 'entree'
                    && count($data['medicaments']) === 1
                    && $data['type'] === 'entree'
                    && $data['medicamentId'] === '1'
                    && is_string($data['csrfToken']);
            }));

        $controller = new SecretaireController(
            $app,
            $db,
            $this->mockSession('token', ['id' => 2, 'role' => 'secretaire'])
        );
        $controller->mouvementsStock();
    }

    public function testEnregistrerMouvementEntreeMetAJourLeStock(): void
    {
        $db = $this->createVetCareDatabase();
        $medicamentId = $this->addMedicament($db, 'Paracétamol', 20, 5, 500.0);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'medicament_id' => (string) $medicamentId,
            'type' => 'entree',
            'quantite' => '5',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/stock/mouvements');
        $app->expects($this->never())->method('halt');

        $controller = new SecretaireController(
            $app,
            $db,
            $this->mockSession('token', ['id' => 2, 'role' => 'secretaire'])
        );
        $controller->enregistrerMouvement();

        $stock = (int) $db->fetchField('SELECT quantite FROM medicaments WHERE id = ?', [$medicamentId]);
        $this->assertSame(25, $stock);

        $mouvements = (int) $db->fetchField('SELECT COUNT(*) FROM mouvements_stock');
        $this->assertSame(1, $mouvements);

        $journaux = (int) $db->fetchField('SELECT COUNT(*) FROM journal_actions');
        $this->assertSame(1, $journaux);
    }

    public function testEnregistrerMouvementRefuseUneSortieSuperieureAuStock(): void
    {
        $db = $this->createVetCareDatabase();
        $medicamentId = $this->addMedicament($db, 'Paracétamol', 3, 5, 500.0);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'medicament_id' => (string) $medicamentId,
            'type' => 'sortie',
            'quantite' => '10',
        ]));
        $app->method('redirect')->willThrowException(new \RuntimeException('Aucune redirection attendue.'));

        $app->expects($this->once())
            ->method('render')
            ->with('secretaire/mouvements_stock', $this->callback(static function (array $data): bool {
                return is_string($data['error'])
                    && str_contains($data['error'], 'Sortie impossible')
                    && $data['values']['quantite'] === '10';
            }));

        $controller = new SecretaireController(
            $app,
            $db,
            $this->mockSession('token', ['id' => 2, 'role' => 'secretaire'])
        );
        $controller->enregistrerMouvement();

        $stock = (int) $db->fetchField('SELECT quantite FROM medicaments WHERE id = ?', [$medicamentId]);
        $this->assertSame(3, $stock);
        $this->assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM mouvements_stock'));
    }

    public function testEnregistrerMouvementRefuseUneQuantiteInvalide(): void
    {
        $db = $this->createVetCareDatabase();
        $medicamentId = $this->addMedicament($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'medicament_id' => (string) $medicamentId,
            'type' => 'sortie',
            'quantite' => '0',
        ]));

        $app->expects($this->once())
            ->method('render')
            ->with('secretaire/mouvements_stock', $this->callback(static function (array $data): bool {
                return is_string($data['error']) && str_contains($data['error'], 'quantité');
            }));

        $controller = new SecretaireController(
            $app,
            $db,
            $this->mockSession('token', ['id' => 2, 'role' => 'secretaire'])
        );
        $controller->enregistrerMouvement();

        $this->assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM mouvements_stock'));
    }

    public function testEnregistrerMouvementRejetteUnJetonCsrfInvalide(): void
    {
        $db = $this->createVetCareDatabase();
        $medicamentId = $this->addMedicament($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'mauvais-token',
            'medicament_id' => (string) $medicamentId,
            'type' => 'entree',
            'quantite' => '5',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('render');

        $controller = new SecretaireController(
            $app,
            $db,
            $this->mockSession('token', ['id' => 2, 'role' => 'secretaire'])
        );
        $controller->enregistrerMouvement();

        $this->assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM mouvements_stock'));
    }

    /**
     * @param array<string, mixed>|null $utilisateur
     */
    private function mockSession(string $csrfToken, ?array $utilisateur = null): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) use ($csrfToken, $utilisateur) {
                if ($key === 'csrf_token') {
                    return $csrfToken;
                }

                if ($key === 'utilisateur') {
                    return $utilisateur;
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
