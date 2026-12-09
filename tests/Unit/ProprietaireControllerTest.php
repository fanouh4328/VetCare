<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProprietaireController;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class ProprietaireControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testIndexSearchesOwnersByName(): void
    {
        $db = $this->createVetCareDatabase();
        $app = $this->createAppWithQuery(['recherche' => 'Paul']);

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/index', $this->callback(
                static function (array $data): bool {
                    $owners = $data['proprietaires'];

                    return count($owners) === 1
                        && $owners[0]['nom'] === 'Rakoto'
                        && $data['recherche'] === 'Paul';
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->index();
    }

    public function testIndexReturnsNoOwnerWhenSearchDoesNotMatch(): void
    {
        $db = $this->createVetCareDatabase();
        $app = $this->createAppWithQuery(['recherche' => 'Inexistant']);

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/index', $this->callback(
                static function (array $data): bool {
                    return count($data['proprietaires']) === 0
                        && $data['totalPages'] === 0
                        && $data['recherche'] === 'Inexistant';
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->index();
    }

    public function testIndexPaginatesSearchResults(): void
    {
        $db = $this->createVetCareDatabase();

        for ($i = 1; $i <= 5; $i++) {
            $db->runQuery(
                'INSERT INTO proprietaires (nom, prenom, telephone, email, adresse)
                 VALUES (?, ?, ?, ?, ?)',
                ["Nom$i", "Paul$i", "03400000$i", "paul$i@test.com", 'Antananarivo']
            );
        }

        $app = $this->createAppWithQuery([
            'recherche' => 'Paul',
            'page' => '2',
        ]);

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/index', $this->callback(
                static function (array $data): bool {
                    return count($data['proprietaires']) === 1
                        && $data['page'] === 2
                        && $data['totalPages'] === 2
                        && $data['recherche'] === 'Paul';
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->index();
    }


    public function testIndexSortsOwnersByNameAscending(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'INSERT INTO proprietaires (nom, prenom) VALUES (?, ?)',
            ['Andry', 'Jean']
        );

        $db->runQuery(
            'INSERT INTO proprietaires (nom, prenom) VALUES (?, ?)',
            ['Zafy', 'Paul']
        );

        $app = $this->createAppWithQuery(['tri' => 'nom_asc']);

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/index', $this->callback(
                static function (array $data): bool {
                    $noms = array_column($data['proprietaires'], 'nom');

                    return $noms === ['Andry', 'Rakoto', 'Zafy']
                        && $data['tri'] === 'nom_asc';
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->index();
    }

    public function testIndexSortsOwnersByNameDescending(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'INSERT INTO proprietaires (nom, prenom) VALUES (?, ?)',
            ['Andry', 'Jean']
        );

        $db->runQuery(
            'INSERT INTO proprietaires (nom, prenom) VALUES (?, ?)',
            ['Zafy', 'Paul']
        );

        $app = $this->createAppWithQuery(['tri' => 'nom_desc']);

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/index', $this->callback(
                static function (array $data): bool {
                    $noms = array_column($data['proprietaires'], 'nom');

                    return $noms === ['Zafy', 'Rakoto', 'Andry']
                        && $data['tri'] === 'nom_desc';
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->index();
    }

    public function testShowDisplaysExistingOwner(): void
    {
        $db = $this->createVetCareDatabase();
        $app = $this->createAppWithQuery([]);

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/show', $this->callback(
                static function (array $data): bool {
                    return isset($data['proprietaire'])
                        && $data['proprietaire']->isHydrated();
                }
            ));

        $app->expects($this->never())
            ->method('halt');

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->show('1');
    }

    public function testShowDisplaysOwnersAnimals(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'INSERT INTO animaux (proprietaire_id, nom, espece, race) VALUES (?, ?, ?, ?)',
            [1, 'Luna', 'Chat', 'Persan']
        );

        $app = $this->createAppWithQuery([]);

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/show', $this->callback(
                static function (array $data): bool {
                    return count($data['animaux']) === 2
                        && $data['animaux'][0]['nom'] === 'Luna'
                        && $data['animaux'][1]['nom'] === 'Milo';
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->show('1');
    }

    public function testShowDisplaysEmptyStateWithoutAnimals(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'INSERT INTO proprietaires (nom, prenom) VALUES (?, ?)',
            ['Zafy', 'Andry']
        );

        $app = $this->createAppWithQuery([]);

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/show', $this->callback(
                static function (array $data): bool {
                    return $data['animaux'] === []
                        && $data['proprietaire']->isHydrated();
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->show('2');
    }

    public function testShowReturns404WhenOwnerDoesNotExist(): void
    {
        $db = $this->createVetCareDatabase();
        $app = $this->createAppWithQuery([]);

        $app->expects($this->once())
            ->method('halt')
            ->with(404, 'Propriétaire introuvable.');

        $app->expects($this->never())
            ->method('render');

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->show('999');
    }

    public function testEditDisplaysExistingOwnerAndStoresCsrfToken(): void
    {
        $db = $this->createVetCareDatabase();
        $app = $this->createAppWithQuery([]);

        $session = $this->mockSession();

        $session->expects($this->once())
            ->method('set')
            ->with('csrf_token', $this->callback(
                static function (string $token): bool {
                    return strlen($token) === 64;
                }
            ));

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/edit', $this->callback(
                static function (array $data): bool {
                    return isset($data['proprietaire'])
                        && $data['proprietaire']->isHydrated()
                        && isset($data['csrfToken'])
                        && strlen($data['csrfToken']) === 64;
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $session
        );

        $controller->edit('1');
    }

    public function testEditReturns404WhenOwnerDoesNotExist(): void
    {
        $db = $this->createVetCareDatabase();
        $app = $this->createAppWithQuery([]);

        $app->expects($this->once())
            ->method('halt')
            ->with(404, 'Propriétaire introuvable.');

        $app->expects($this->never())
            ->method('render');

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->edit('999');
    }

    public function testCreateDisplaysFormAndStoresCsrfToken(): void
    {
        $db = $this->createVetCareDatabase();
        $app = $this->createAppWithQuery([]);

        $session = $this->mockSession();

        $session->expects($this->once())
            ->method('set')
            ->with('csrf_token', $this->callback(
                static function (string $token): bool {
                    return strlen($token) === 64;
                }
            ));

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/create', $this->callback(
                static function (array $data): bool {
                    return isset($data['csrfToken'])
                        && strlen($data['csrfToken']) === 64;
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $session
        );

        $controller->create();
    }

    public function testStoreReturns403WhenCsrfTokenIsInvalid(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'halt', 'redirect'])
            ->getMock();

        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'faux-token',
            'nom' => 'Rakoto',
            'prenom' => 'Paul',
        ]);

        $app->method('request')->willReturn($request);

        $session = $this->mockSession();
        $session->method('get')->willReturn('token-valide');

        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Requête invalide.');

        $app->expects($this->never())
            ->method('redirect');

        $controller = new ProprietaireController(
            $app,
            $db,
            $session
        );

        $controller->store();
    }

    public function testStoreRendersErrorsWhenNameIsMissing(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'halt', 'redirect'])
            ->getMock();

        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'token-valide',
            'nom' => '',
            'prenom' => 'Paul',
        ]);

        $app->method('request')->willReturn($request);

        $session = $this->mockSession();
        $session->method('get')->willReturn('token-valide');

        $app->expects($this->never())
            ->method('redirect');

        $app->expects($this->never())
            ->method('halt');

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/create', $this->callback(
                static function (array $data): bool {
                    return isset($data['errors']['nom'])
                        && $data['values']['nom'] === ''
                        && $data['values']['prenom'] === 'Paul';
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $session
        );

        $controller->store();
    }

    public function testStoreRejectsAnInvalidEmail(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createAppWithForm([
            'csrf_token' => 'token-valide',
            'nom' => 'Rakoto',
            'prenom' => 'Paul',
            'email' => 'pas-un-email',
        ]);

        $app->expects($this->never())
            ->method('redirect');

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/create', $this->callback(
                static function (array $data): bool {
                    return isset($data['errors']['email'])
                        && $data['values']['email'] === 'pas-un-email';
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->store();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM proprietaires');
        $this->assertSame(1, $count);
    }

    public function testStoreRejectsAnInvalidPhone(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createAppWithForm([
            'csrf_token' => 'token-valide',
            'nom' => 'Rakoto',
            'prenom' => 'Paul',
            'telephone' => 'abc',
        ]);

        $app->expects($this->never())
            ->method('redirect');

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/create', $this->callback(
                static function (array $data): bool {
                    return isset($data['errors']['telephone']);
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->store();
    }

    public function testUpdateRendersErrorsForInvalidEmailAndKeepsValues(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createAppWithForm([
            'csrf_token' => 'token-valide',
            'nom' => 'Rakoto',
            'prenom' => 'Paul',
            'email' => 'pas-un-email',
        ]);

        $app->expects($this->never())
            ->method('redirect');

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/edit', $this->callback(
                static function (array $data): bool {
                    return isset($data['errors']['email'])
                        && $data['values']['email'] === 'pas-un-email'
                        && $data['proprietaire']->isHydrated();
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->update('1');

        $email = $db->fetchField('SELECT email FROM proprietaires WHERE id = 1');
        $this->assertSame('paul@test.com', $email);
    }

    /**
     * @param array<string, mixed> $query
     * @return Engine&MockObject
     */
    private function createAppWithQuery(array $query): Engine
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
     * @param array<string, mixed> $data
     * @return Engine&MockObject
     */
    private function createAppWithForm(array $data): Engine
    {
        $request = new Request();
        $request->data = new Collection($data);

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
    private function mockSession(): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['set', 'get'])
            ->getMock();

        $session->method('set')->willReturnSelf();
        $session->method('get')->willReturn('token-valide');

        return $session;
    }
}
