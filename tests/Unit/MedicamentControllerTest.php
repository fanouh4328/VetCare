<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\MedicamentController;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class MedicamentControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testIndexListsMedicaments(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db);

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWithQuery([]));
        $app->expects($this->once())
            ->method('render')
            ->with('medicaments/index', $this->callback(static function (array $data): bool {
                return is_array($data['medicaments'])
                    && count($data['medicaments']) === 1
                    && $data['medicaments'][0]->getData()['nom'] === 'Paracétamol'
                    && $data['search'] === ''
                    && is_string($data['csrfToken']);
            }));

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->index();
    }

    public function testIndexFiltersMedicamentsWithTheSearchTerm(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db, 'Paracétamol');
        $this->addMedicament($db, 'Amoxicilline');

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWithQuery(['q' => 'amoxi']));
        $app->expects($this->once())
            ->method('render')
            ->with('medicaments/index', $this->callback(static function (array $data): bool {
                return count($data['medicaments']) === 1
                    && $data['medicaments'][0]->getData()['nom'] === 'Amoxicilline'
                    && $data['search'] === 'amoxi';
            }));

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->index();
    }

    public function testIndexFiltersMedicamentsWithLowStock(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db, 'Paracétamol', 20, 5);
        $this->addMedicament($db, 'Amoxicilline', 3, 5);

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWithQuery(['alerte' => 'bas']));
        $app->expects($this->once())
            ->method('render')
            ->with('medicaments/index', $this->callback(static function (array $data): bool {
                return count($data['medicaments']) === 1
                    && $data['medicaments'][0]->getData()['nom'] === 'Amoxicilline'
                    && $data['alerteBas'] === true;
            }));

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->index();
    }

    public function testCreateRendersTheForm(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWithQuery([]));
        $app->expects($this->once())
            ->method('render')
            ->with('medicaments/create', $this->callback(static function (array $data): bool {
                return $data['values']['nom'] === ''
                    && $data['values']['quantite'] === '0'
                    && $data['values']['seuil_alerte'] === '0'
                    && $data['errors'] === []
                    && is_string($data['csrfToken']);
            }));

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->create();
    }

    public function testStoreWritesTheCreationInTheJournal(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'nom' => 'Amoxicilline',
            'description' => 'Antibiotique',
            'quantite' => '12',
            'seuil_alerte' => '3',
            'prix' => '1500',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with($this->stringStartsWith('/medicaments/'));

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->store();

        $journal = $db->fetchRow('SELECT action, entite, details FROM journal_actions');
        $this->assertInstanceOf(Collection::class, $journal);

        $donnees = $journal->getData();
        $this->assertSame('creation', $donnees['action']);
        $this->assertSame('medicament', $donnees['entite']);
        $this->assertStringContainsString('Amoxicilline', (string) $donnees['details']);
    }

    public function testStoreCreatesTheMedicament(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'nom' => 'Amoxicilline',
            'description' => 'Antibiotique',
            'quantite' => '12',
            'seuil_alerte' => '3',
            'prix' => '1500.50',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/medicaments/1');

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->store();

        $row = $db->fetchRow('SELECT nom, description, quantite, seuil_alerte, prix FROM medicaments WHERE id = 1');
        $this->assertInstanceOf(Collection::class, $row);

        $medicament = $row->getData();
        $this->assertSame('Amoxicilline', $medicament['nom']);
        $this->assertSame('Antibiotique', $medicament['description']);
        $this->assertSame(12, (int) $medicament['quantite']);
        $this->assertSame(3, (int) $medicament['seuil_alerte']);
        $this->assertSame(1500.5, (float) $medicament['prix']);
    }

    public function testStoreRendersErrorsForAnInvalidForm(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'nom' => '   ',
            'quantite' => '-4',
            'seuil_alerte' => 'abc',
            'prix' => '12.345',
        ]));
        $app->expects($this->once())
            ->method('render')
            ->with('medicaments/create', $this->callback(static function (array $data): bool {
                return isset(
                    $data['errors']['nom'],
                    $data['errors']['quantite'],
                    $data['errors']['seuil_alerte'],
                    $data['errors']['prix']
                );
            }));
        $app->expects($this->never())->method('redirect');

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->store();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM medicaments');
        $this->assertSame(0, $count);
    }

    public function testStoreRefusesTheVeterinarian(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new MedicamentController($app, $db, $this->mockSession('veterinaire'));
        $controller->store();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM medicaments');
        $this->assertSame(0, $count);
    }

    public function testIndexListsPrescribedMedicinesMissingFromTheStock(): void
    {
        $db = $this->createVetCareDatabase();
        $db->runQuery(
            'INSERT INTO prescriptions (consultation_id, medicament_id, medicament_nom, dosage, frequence, duree, quantite)'
            . " VALUES (1, NULL, 'Ivermectine', '1 ml', '1 fois', '3 jours', 1)"
        );

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWithQuery([]));
        $app->expects($this->once())
            ->method('render')
            ->with('medicaments/index', $this->callback(static function (array $data): bool {
                return isset($data['aAjouter'][0])
                    && $data['aAjouter'][0]->getData()['medicament_nom'] === 'Ivermectine'
                    && $data['peutGererStock'] === true;
            }));

        $controller = new MedicamentController($app, $db, $this->mockSession('secretaire'));
        $controller->index();
    }

    public function testStoreRejectsAnInvalidCsrfToken(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'mauvais-token',
            'nom' => 'Paracétamol',
            'quantite' => '10',
            'seuil_alerte' => '2',
            'prix' => '500',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->store();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM medicaments');
        $this->assertSame(0, $count);
    }

    public function testShowRendersTheMedicamentAndItsMovements(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db, 'Paracétamol', 4, 5);
        $this->addMouvementStock($db, 1, 1, 'sortie', 2);

        $app = $this->createApp();
        $app->expects($this->once())
            ->method('render')
            ->with('medicaments/show', $this->callback(static function (array $data): bool {
                if (!is_array($data['mouvements']) || count($data['mouvements']) !== 1) {
                    return false;
                }

                $medicament = $data['medicament']->getData();
                $mouvement = $data['mouvements'][0]->getData();

                return $data['medicament'] instanceof Collection
                    && $medicament['nom'] === 'Paracétamol'
                    && (int) $medicament['quantite'] <= (int) $medicament['seuil_alerte']
                    && $mouvement['type'] === 'sortie'
                    && $mouvement['utilisateur_nom'] === 'Rakoto'
                    && $data['error'] === null;
            }));

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->show('1');
    }

    public function testShowHaltsWith404WhenTheMedicamentDoesNotExist(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp();
        $app->expects($this->never())->method('render');
        $app->expects($this->once())
            ->method('halt')
            ->with(404, $this->anything());

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->show('999');
    }

    public function testEditRendersTheFormWithCurrentValues(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db, 'Paracétamol', 20, 5, 500.0);

        $app = $this->createApp();
        $app->expects($this->once())
            ->method('render')
            ->with('medicaments/edit', $this->callback(static function (array $data): bool {
                return $data['values']['nom'] === 'Paracétamol'
                    && $data['values']['quantite'] === '20'
                    && $data['values']['seuil_alerte'] === '5'
                    && $data['errors'] === [];
            }));

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->edit('1');
    }

    public function testUpdateSavesTheMedicament(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db, 'Paracétamol');

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'nom' => 'Paracétamol 500 mg',
            'description' => 'Comprimés',
            'quantite' => '7',
            'seuil_alerte' => '10',
            'prix' => '750',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/medicaments/1');

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->update('1');

        $row = $db->fetchRow('SELECT nom, quantite, seuil_alerte, prix FROM medicaments WHERE id = 1');
        $this->assertInstanceOf(Collection::class, $row);

        $medicament = $row->getData();
        $this->assertSame('Paracétamol 500 mg', $medicament['nom']);
        $this->assertSame(7, (int) $medicament['quantite']);
        $this->assertSame(10, (int) $medicament['seuil_alerte']);
        $this->assertSame(750.0, (float) $medicament['prix']);
    }

    public function testDestroyMovesAMedicamentWithMovementsToTheTrash(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db);
        $this->addMouvementStock($db);

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/medicaments');

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->destroy('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM medicaments WHERE id = 1');
        $this->assertSame(1, $count);

        $deletedAt = $db->fetchField('SELECT deleted_at FROM medicaments WHERE id = 1');
        $this->assertNotNull($deletedAt);

        $action = $db->fetchField('SELECT action FROM journal_actions WHERE entite = ?', ['medicament']);
        $this->assertSame('corbeille', $action);
    }

    public function testDestroyMovesAMedicamentWithoutMovementsToTheTrash(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db);

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/medicaments');

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->destroy('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM medicaments WHERE id = 1');
        $this->assertSame(1, $count);
        $this->assertNotNull($db->fetchField('SELECT deleted_at FROM medicaments WHERE id = 1'));
    }

    public function testIndexHidesMedicamentsInTheTrash(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db, 'Paracétamol');

        $db->runQuery(
            'INSERT INTO medicaments (nom, quantite, seuil_alerte, prix, deleted_at)
             VALUES (?, ?, ?, ?, ?)',
            ['Amoxicilline', 10, 2, 1500.0, '2026-12-17 10:00:00']
        );

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWithQuery([]));
        $app->expects($this->once())
            ->method('render')
            ->with('medicaments/index', $this->callback(static function (array $data): bool {
                return count($data['medicaments']) === 1
                    && $data['medicaments'][0]->getData()['nom'] === 'Paracétamol';
            }));

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->index();
    }

    public function testRestaurerRestoresTheMedicamentAndLogsIt(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db, 'Paracétamol');

        $db->runQuery(
            'UPDATE medicaments SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/corbeille?type=medicaments');

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->restaurer('1');

        $deletedAt = $db->fetchField('SELECT deleted_at FROM medicaments WHERE id = 1');
        $this->assertNull($deletedAt);

        $action = $db->fetchField('SELECT action FROM journal_actions WHERE entite = ?', ['medicament']);
        $this->assertSame('restauration', $action);
    }

    public function testSupprimerDefinitivementIsRefusedForANonAdmin(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db);

        $db->runQuery(
            'UPDATE medicaments SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, "Action réservée à l'administrateur.");

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->supprimerDefinitivement('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM medicaments WHERE id = 1');
        $this->assertSame(1, $count);
    }

    public function testSupprimerDefinitivementIsRefusedWhenMovementsExist(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db);
        $this->addMouvementStock($db);

        $db->runQuery(
            'UPDATE medicaments SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('halt')
            ->with(409, $this->stringContains('Suppression définitive impossible'));

        $controller = new MedicamentController(
            $app,
            $db,
            $this->mockSession('administrateur')
        );
        $controller->supprimerDefinitivement('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM medicaments WHERE id = 1');
        $this->assertSame(1, $count);
    }

    public function testSupprimerDefinitivementDeletesForTheAdminAndLogsIt(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db);

        $db->runQuery(
            'UPDATE medicaments SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/corbeille?type=medicaments');

        $controller = new MedicamentController(
            $app,
            $db,
            $this->mockSession('administrateur')
        );
        $controller->supprimerDefinitivement('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM medicaments WHERE id = 1');
        $this->assertSame(0, $count);

        $journal = $db->fetchRow('SELECT action, entite, entite_id, utilisateur_id FROM journal_actions');
        $this->assertInstanceOf(Collection::class, $journal);
        $this->assertSame('suppression_definitive', $journal->getData()['action']);
        $this->assertSame(1, (int) $journal->getData()['entite_id']);
        $this->assertSame(1, (int) $journal->getData()['utilisateur_id']);
    }

    public function testEntreeIncreasesTheStockAndRecordsTheMovement(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db, 'Paracétamol', 10, 5);

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'type' => 'entree',
            'quantite' => '15',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/medicaments/1');

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->ajouterMouvement('1');

        $quantite = (int) $db->fetchField('SELECT quantite FROM medicaments WHERE id = 1');
        $this->assertSame(25, $quantite);

        $row = $db->fetchRow('SELECT type, quantite, utilisateur_id FROM mouvements_stock WHERE medicament_id = 1');
        $this->assertInstanceOf(Collection::class, $row);

        $mouvement = $row->getData();
        $this->assertSame('entree', $mouvement['type']);
        $this->assertSame(15, (int) $mouvement['quantite']);
        $this->assertSame(1, (int) $mouvement['utilisateur_id']);
    }

    public function testSortieDecreasesTheStock(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db, 'Paracétamol', 10, 5);

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'type' => 'sortie',
            'quantite' => '4',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/medicaments/1');

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->ajouterMouvement('1');

        $quantite = (int) $db->fetchField('SELECT quantite FROM medicaments WHERE id = 1');
        $this->assertSame(6, $quantite);
    }

    public function testSortieAboveTheStockIsRefused(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db, 'Paracétamol', 3, 5);

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'type' => 'sortie',
            'quantite' => '10',
        ]));
        $app->expects($this->once())
            ->method('render')
            ->with('medicaments/show', $this->callback(static function (array $data): bool {
                return is_string($data['error'])
                    && strpos($data['error'], 'Sortie impossible') === 0;
            }));
        $app->expects($this->never())->method('redirect');

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->ajouterMouvement('1');

        $quantite = (int) $db->fetchField('SELECT quantite FROM medicaments WHERE id = 1');
        $this->assertSame(3, $quantite);

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM mouvements_stock');
        $this->assertSame(0, $count);
    }

    public function testMouvementWithAZeroQuantityIsRefused(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addMedicament($db, 'Paracétamol', 10, 5);

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'type' => 'entree',
            'quantite' => '0',
        ]));
        $app->expects($this->once())
            ->method('render')
            ->with('medicaments/show', $this->callback(static function (array $data): bool {
                return is_string($data['error']);
            }));
        $app->expects($this->never())->method('redirect');

        $controller = new MedicamentController($app, $db, $this->mockSession());
        $controller->ajouterMouvement('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM mouvements_stock');
        $this->assertSame(0, $count);
    }

    /**
     * @return Engine&MockObject
     */
    private function createApp(): Engine
    {
        return $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();
    }

    /**
     * @return Session&MockObject
     */
    private function mockSession(string $role = 'secretaire'): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) use ($role) {
                if ($key === 'csrf_token') {
                    return 'token';
                }

                if ($key === 'utilisateur') {
                    return ['id' => 1, 'nom' => 'Rakoto', 'prenom' => 'Jean', 'role' => $role];
                }

                return null;
            }
        );
        $session->method('set')->willReturnSelf();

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
