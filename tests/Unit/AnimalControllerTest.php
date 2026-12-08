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

    public function testDestroyRefusesToDeleteAnAnimalWithConsultations(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('render')
            ->with('animals/show', $this->callback(static function (array $data): bool {
                return is_string($data['error'])
                    && strpos($data['error'], 'Suppression impossible') === 0;
            }));
        $app->expects($this->never())->method('redirect');

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->destroy('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM animaux WHERE id = 1');
        $this->assertSame(1, $count);
    }

    public function testDestroyDeletesAnAnimalWithoutConsultations(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/consultations');

        $controller = new AnimalController($app, $db, $this->mockSession('token'));
        $controller->destroy('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM animaux WHERE id = 1');
        $this->assertSame(0, $count);
    }

    private function mockSession(string $csrfToken): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) use ($csrfToken) {
                return $key === 'csrf_token' ? $csrfToken : null;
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
}
