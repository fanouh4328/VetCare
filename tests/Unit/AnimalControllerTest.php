<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AnimalController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class AnimalControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testShowRendersAnimalWithItsOwner(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('animals/show', $this->callback(static function (array $data): bool {
                if (!($data['animal'] instanceof Collection)) {
                    return false;
                }

                $animal = $data['animal']->getData();

                return $animal['nom'] === 'Milo'
                    && $animal['espece'] === 'Chien'
                    && $animal['proprietaire_nom'] === 'Rakoto'
                    && $animal['proprietaire_prenom'] === 'Paul'
                    && $data['error'] === null;
            }));

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->show('1');
    }

    public function testShowRendersTheAnimalConsultationHistory(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-11-01 09:00:00', 'Vaccination');
        $this->addConsultation($db, 1, 1, '2026-12-05 14:30:00', 'Boiterie');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('animals/show', $this->callback(static function (array $data): bool {
                if (!is_array($data['consultations']) || count($data['consultations']) !== 2) {
                    return false;
                }

                $first = $data['consultations'][0];

                if (!($first instanceof Collection)) {
                    return false;
                }

                $consultation = $first->getData();

                return $consultation['motif'] === 'Boiterie'
                    && $consultation['utilisateur_nom'] === 'Rakoto'
                    && $data['error'] === null;
            }));

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->show('1');
    }

    public function testShowRendersAnEmptyHistoryWhenTheAnimalHasNoConsultation(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('animals/show', $this->callback(static function (array $data): bool {
                return $data['consultations'] === [];
            }));

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->show('1');
    }

    public function testShowHaltsWith404WhenAnimalDoesNotExist(): void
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

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->show('999');
    }

    public function testEditRendersTheAnimalForm(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('animals/edit', $this->callback(static function (array $data): bool {
                return $data['values']['nom'] === 'Milo'
                    && $data['values']['espece'] === 'Chien'
                    && $data['values']['proprietaire_id'] === 1
                    && $data['errors'] === []
                    && is_string($data['csrfToken']);
            }));

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->edit('1');
    }

    public function testUpdateSavesTheAnimal(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'proprietaire_id' => '1',
            'nom' => 'Milo Modifié',
            'espece' => 'Chien',
            'race' => 'Berger',
            'sexe' => 'Mâle',
            'date_naissance' => '2022-03-20',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/animaux/1');

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->update('1');

        $row = $db->fetchRow('SELECT nom, race, date_naissance FROM animaux WHERE id = 1');
        $this->assertInstanceOf(Collection::class, $row);

        $animal = $row->getData();
        $this->assertSame('Milo Modifié', $animal['nom']);
        $this->assertSame('Berger', $animal['race']);
        $this->assertSame('2022-03-20', $animal['date_naissance']);
    }

    public function testUpdateRejectsAnInvalidCsrfToken(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'mauvais-token',
            'proprietaire_id' => '1',
            'nom' => 'Pirate',
            'espece' => 'Chien',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->update('1');

        $row = $db->fetchRow('SELECT nom FROM animaux WHERE id = 1');
        $this->assertInstanceOf(Collection::class, $row);

        $animal = $row->getData();
        $this->assertSame('Milo', $animal['nom']);
    }

    public function testUpdateRendersErrorsWhenTheNameIsEmpty(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'proprietaire_id' => '1',
            'nom' => '   ',
            'espece' => 'Chien',
        ]));
        $app->expects($this->once())
            ->method('render')
            ->with('animals/edit', $this->callback(static function (array $data): bool {
                return isset($data['errors']['nom'])
                    && $data['values']['nom'] === '';
            }));
        $app->expects($this->never())->method('redirect');

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->update('1');
    }

    public function testDestroyMovesAnAnimalWithConsultationsToTheTrash(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/animaux');

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->destroy('1');

        $this->assertNotNull($db->fetchField('SELECT deleted_at FROM animaux WHERE id = 1'));

        $action = $db->fetchField('SELECT action FROM journal_actions WHERE entite = ?', ['animal']);
        $this->assertSame('corbeille', $action);
    }

    public function testIndexHidesAnimalsInTheTrash(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'UPDATE animaux SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWithQuery([]));
        $app->expects($this->once())
            ->method('render')
            ->with('animals/index', $this->callback(static function (array $data): bool {
                return $data['animaux'] === [];
            }));

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->index();
    }

    public function testRestaurerRestoresTheAnimalAndLogsIt(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'UPDATE animaux SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/corbeille?type=animaux');

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->restaurer('1');

        $this->assertNull($db->fetchField('SELECT deleted_at FROM animaux WHERE id = 1'));

        $action = $db->fetchField('SELECT action FROM journal_actions WHERE entite = ?', ['animal']);
        $this->assertSame('restauration', $action);
    }

    public function testSupprimerDefinitivementIsRefusedForANonAdmin(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'UPDATE animaux SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, "Action réservée à l'administrateur.");

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->supprimerDefinitivement('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM animaux WHERE id = 1');
        $this->assertSame(1, $count);
    }

    public function testSupprimerDefinitivementIsRefusedWithConsultations(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);

        $db->runQuery(
            'UPDATE animaux SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('halt')
            ->with(409, $this->stringContains('Suppression définitive impossible'));

        $controller = new AnimalController(
            $app,
            $db,
            $this->mockSession('token', 'administrateur')
        );
        $controller->supprimerDefinitivement('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM animaux WHERE id = 1');
        $this->assertSame(1, $count);
    }

    public function testSupprimerDefinitivementDeletesForTheAdminAndLogsIt(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'UPDATE animaux SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/corbeille?type=animaux');

        $controller = new AnimalController(
            $app,
            $db,
            $this->mockSession('token', 'administrateur')
        );
        $controller->supprimerDefinitivement('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM animaux WHERE id = 1');
        $this->assertSame(0, $count);

        $journal = $db->fetchRow('SELECT action, entite, entite_id, utilisateur_id FROM journal_actions');
        $this->assertInstanceOf(Collection::class, $journal);
        $this->assertSame('suppression_definitive', $journal->getData()['action']);
        $this->assertSame(1, (int) $journal->getData()['entite_id']);
    }

    public function testIndexListsAnimalsWithTheirOwner(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWithQuery(['q' => '']));
        $app->expects($this->once())
            ->method('render')
            ->with('animals/index', $this->callback(static function (array $data): bool {
                if (!is_array($data['animaux']) || count($data['animaux']) !== 1) {
                    return false;
                }

                $first = $data['animaux'][0];

                if (!($first instanceof Collection)) {
                    return false;
                }

                $animal = $first->getData();

                return $animal['nom'] === 'Milo'
                    && $animal['proprietaire_nom'] === 'Rakoto'
                    && $data['search'] === ''
                    && is_string($data['csrfToken']);
            }));

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->index();
    }

    public function testIndexFiltersAnimalsWithTheSearchTerm(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addAnimal($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWithQuery(['q' => 'chat']));
        $app->expects($this->once())
            ->method('render')
            ->with('animals/index', $this->callback(static function (array $data): bool {
                if (!is_array($data['animaux']) || count($data['animaux']) !== 1) {
                    return false;
                }

                $first = $data['animaux'][0];

                return $first instanceof Collection
                    && $first->getData()['nom'] === 'Luna'
                    && $data['search'] === 'chat';
            }));

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->index();
    }

    public function testIndexSearchesByOwnerName(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWithQuery(['q' => 'Paul']));
        $app->expects($this->once())
            ->method('render')
            ->with('animals/index', $this->callback(static function (array $data): bool {
                return count($data['animaux']) === 1;
            }));

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->index();
    }

    public function testIndexReturnsNoAnimalWhenTheSearchMatchesNothing(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWithQuery(['q' => '%']));
        $app->expects($this->once())
            ->method('render')
            ->with('animals/index', $this->callback(static function (array $data): bool {
                return $data['animaux'] === [];
            }));

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->index();
    }

    public function testCreateRendersTheFormWithOwners(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('animals/create', $this->callback(static function (array $data): bool {
                if (!is_array($data['proprietaires']) || count($data['proprietaires']) !== 1) {
                    return false;
                }

                return $data['values']['nom'] === ''
                    && $data['values']['proprietaire_id'] === ''
                    && $data['errors'] === []
                    && is_string($data['csrfToken']);
            }));

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->create();
    }

    public function testStoreCreatesTheAnimal(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'proprietaire_id' => '1',
            'nom' => 'Luna',
            'espece' => 'Chat',
            'race' => '',
            'sexe' => 'Femelle',
            'date_naissance' => '2023-06-20',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/animaux/2');

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->store();

        $row = $db->fetchRow('SELECT nom, espece, race, sexe FROM animaux WHERE id = 2');
        $this->assertInstanceOf(Collection::class, $row);

        $animal = $row->getData();
        $this->assertSame('Luna', $animal['nom']);
        $this->assertSame('Chat', $animal['espece']);
        $this->assertNull($animal['race']);
        $this->assertSame('Femelle', $animal['sexe']);
    }

    public function testStoreRendersErrorsWhenRequiredFieldsAreMissing(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'proprietaire_id' => '1',
            'nom' => '',
            'espece' => '',
        ]));
        $app->expects($this->once())
            ->method('render')
            ->with('animals/create', $this->callback(static function (array $data): bool {
                return isset($data['errors']['nom'], $data['errors']['espece']);
            }));
        $app->expects($this->never())->method('redirect');

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->store();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM animaux');
        $this->assertSame(1, $count);
    }

    public function testStoreRejectsAnUnknownOwner(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'proprietaire_id' => '999',
            'nom' => 'Luna',
            'espece' => 'Chat',
        ]));
        $app->expects($this->once())
            ->method('render')
            ->with('animals/create', $this->callback(static function (array $data): bool {
                return isset($data['errors']['proprietaire_id']);
            }));
        $app->expects($this->never())->method('redirect');

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->store();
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
            'proprietaire_id' => '1',
            'nom' => 'Luna',
            'espece' => 'Chat',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->store();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM animaux');
        $this->assertSame(1, $count);
    }


    public function testIndexFiltersAnimalsBySpecies(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addAnimal($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWithQuery(['espece' => 'Chat']));
        $app->expects($this->once())
            ->method('render')
            ->with('animals/index', $this->callback(static function (array $data): bool {
                return count($data['animaux']) === 1
                    && $data['animaux'][0]->getData()['nom'] === 'Luna'
                    && $data['espece'] === 'Chat'
                    && $data['total'] === 1;
            }));

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->index();
    }

    public function testIndexPaginatesAnimals(): void
    {
        $db = $this->createVetCareDatabase();

        for ($i = 1; $i <= 10; $i++) {
            $this->addAnimal($db, 1, 'Luna ' . $i);
        }

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWithQuery(['page' => '2']));
        $app->expects($this->once())
            ->method('render')
            ->with('animals/index', $this->callback(static function (array $data): bool {
                return count($data['animaux']) === 1
                    && $data['total'] === 11
                    && $data['totalPages'] === 2
                    && $data['page'] === 2;
            }));

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->index();
    }

    private function mockSession(string $csrfToken, string $role = 'veterinaire'): Session
{
    $session = $this->getMockBuilder(Session::class)
        ->disableOriginalConstructor()
        ->onlyMethods(['get', 'set'])
        ->getMock();

    $session->method('get')->willReturnCallback(
        static function (string $key) use ($csrfToken, $role) {
            if ($key === 'csrf_token') {
                return $csrfToken;
            }

            if ($key === 'utilisateur') {
                return [
                    'id' => 1,
                    'nom' => 'Rakoto',
                    'prenom' => 'Jean',
                    'role' => $role
                ];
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
