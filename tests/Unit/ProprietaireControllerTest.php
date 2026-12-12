<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProprietaireController;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class ProprietaireControllerTest extends TestCase
{
    use VetCareDatabase;

    /** @var array<string, mixed> */
    private array $sessionStore = [];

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

    public function testIndexDisplaysTotalCountAndFlash(): void
    {
        $db = $this->createVetCareDatabase();
        $app = $this->createAppWithQuery([]);

        $this->sessionStore = [
            'flash_type' => 'success',
            'flash_message' => 'Propriétaire ajouté avec succès.',
        ];

        $session = $this->recordingSession();

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/index', $this->callback(
                static function (array $data): bool {
                    return $data['total'] === 1
                        && $data['flash']['type'] === 'success'
                        && $data['flash']['message'] === 'Propriétaire ajouté avec succès.';
                }
            ));

        $controller = new ProprietaireController(
            $app,
            $db,
            $session
        );

        $controller->index();

        $this->assertArrayNotHasKey('flash_message', $this->sessionStore);
    }

    public function testShowPassesValuesAndDeleteCsrfToken(): void
    {
        $db = $this->createVetCareDatabase();
        $app = $this->createAppWithQuery([]);

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/show', $this->callback(
                static function (array $data): bool {
                    return $data['values']['nom'] === 'Rakoto'
                        && $data['values']['telephone'] === '0340000001'
                        && $data['animaux'] === []
                        && strlen($data['csrfToken']) === 64;
                }
            ));

        $db->runQuery('DELETE FROM animaux');

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->show('1');
    }

    public function testStoreSetsSuccessFlashAndRedirects(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createAppWithForm([
            'csrf_token' => 'token-valide',
            'nom' => 'Zafy',
            'prenom' => 'Andry',
            'telephone' => '0340000002',
        ]);

        $session = $this->recordingSession();

        $app->expects($this->never())
            ->method('halt');

        $app->expects($this->once())
            ->method('redirect')
            ->with('/proprietaires');

        $controller = new ProprietaireController(
            $app,
            $db,
            $session
        );

        $controller->store();

        $this->assertSame('success', $this->sessionStore['flash_type'] ?? null);
        $this->assertSame('Propriétaire ajouté avec succès.', $this->sessionStore['flash_message'] ?? null);
    }

    public function testStoreWritesTheCreationInTheJournal(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createAppWithForm([
            'csrf_token' => 'token-valide',
            'nom' => 'Zafy',
            'prenom' => 'Andry',
            'telephone' => '0340000002',
            'email' => 'andry@test.com',
            'adresse' => 'Toamasina',
        ]);

        $app->expects($this->once())
            ->method('redirect')
            ->with('/proprietaires');

        $controller = new ProprietaireController($app, $db, $this->recordingSession());
        $controller->store();

        $journal = $db->fetchRow('SELECT action, entite, details FROM journal_actions');
        $this->assertInstanceOf(Collection::class, $journal);

        $donnees = $journal->getData();
        $this->assertSame('creation', $donnees['action']);
        $this->assertSame('proprietaire', $donnees['entite']);
        $this->assertStringContainsString('Andry Zafy', (string) $donnees['details']);
        $this->assertStringContainsString('0340000002', (string) $donnees['details']);
    }

    public function testUpdateWritesTheChangedFieldsInTheJournal(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createAppWithForm([
            'csrf_token' => 'token-valide',
            'nom' => 'Rakoto',
            'prenom' => 'Paulo',
            'telephone' => '0340000001',
            'email' => 'paul@test.com',
            'adresse' => 'Antananarivo',
        ]);

        $app->expects($this->once())
            ->method('redirect')
            ->with('/proprietaires');

        $controller = new ProprietaireController($app, $db, $this->recordingSession());
        $controller->update('1');

        $journal = $db->fetchRow('SELECT action, details FROM journal_actions');
        $this->assertInstanceOf(Collection::class, $journal);

        $donnees = $journal->getData();
        $this->assertSame('modification', $donnees['action']);
        $this->assertStringContainsString('champs modifiés : prénom', (string) $donnees['details']);
    }

    public function testUpdateSetsSuccessFlashAndRedirects(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createAppWithForm([
            'csrf_token' => 'token-valide',
            'nom' => 'Rakoto',
            'prenom' => 'Paulo',
        ]);

        $session = $this->recordingSession();

        $app->expects($this->once())
            ->method('redirect')
            ->with('/proprietaires');

        $controller = new ProprietaireController(
            $app,
            $db,
            $session
        );

        $controller->update('1');

        $this->assertSame('Propriétaire modifié avec succès.', $this->sessionStore['flash_message'] ?? null);
        $this->assertSame('Paulo', $db->fetchField('SELECT prenom FROM proprietaires WHERE id = 1'));
    }

    public function testDeleteMovesTheOwnerToTheTrashAndLogsIt(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery('INSERT INTO proprietaires (nom, prenom) VALUES (?, ?)', ['Zafy', 'Andry']);

        $app = $this->createAppWithForm(['csrf_token' => 'token-valide']);

        $session = $this->recordingSession();

        $app->expects($this->once())
            ->method('redirect')
            ->with('/proprietaires');

        $controller = new ProprietaireController(
            $app,
            $db,
            $session
        );

        $controller->delete('2');

        $this->assertSame('Propriétaire déplacé dans la corbeille.', $this->sessionStore['flash_message'] ?? null);

        $deletedAt = $db->fetchField('SELECT deleted_at FROM proprietaires WHERE id = 2');
        $this->assertNotNull($deletedAt);

        $journal = $db->fetchRow(
            'SELECT action, entite, entite_id, utilisateur_id FROM journal_actions'
        );
        $this->assertInstanceOf(Collection::class, $journal);
        $this->assertSame('corbeille', $journal->getData()['action']);
        $this->assertSame('proprietaire', $journal->getData()['entite']);
        $this->assertSame(2, (int) $journal->getData()['entite_id']);
    }

    public function testIndexHidesOwnersInTheTrash(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'INSERT INTO proprietaires (nom, prenom, deleted_at) VALUES (?, ?, ?)',
            ['Zafy', 'Andry', '2026-12-17 10:00:00']
        );

        $app = $this->createAppWithQuery([]);

        $app->expects($this->once())
            ->method('render')
            ->with('proprietaires/index', $this->callback(
                static function (array $data): bool {
                    return count($data['proprietaires']) === 1
                        && $data['proprietaires'][0]['nom'] === 'Rakoto'
                        && $data['total'] === 1;
                }
            ));

        $controller = new ProprietaireController($app, $db, $this->mockSession());
        $controller->index();
    }

    public function testRestaurerRestoresTheOwnerAndLogsIt(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'UPDATE proprietaires SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->createAppWithForm(['csrf_token' => 'token-valide']);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/corbeille?type=proprietaires');

        $controller = new ProprietaireController($app, $db, $this->mockSession());
        $controller->restaurer('1');

        $deletedAt = $db->fetchField('SELECT deleted_at FROM proprietaires WHERE id = 1');
        $this->assertNull($deletedAt);

        $action = $db->fetchField('SELECT action FROM journal_actions WHERE entite = ?', ['proprietaire']);
        $this->assertSame('restauration', $action);
    }

    public function testSupprimerDefinitivementIsRefusedForANonAdmin(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'UPDATE proprietaires SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->createAppWithForm(['csrf_token' => 'token-valide']);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, "Action réservée à l'administrateur.");
        $app->expects($this->never())
            ->method('redirect');

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSessionWithRole('veterinaire')
        );
        $controller->supprimerDefinitivement('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM proprietaires WHERE id = 1');
        $this->assertSame(1, $count);
    }

    public function testSupprimerDefinitivementDeletesForTheAdminAndLogsIt(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery('DELETE FROM animaux');
        $db->runQuery(
            'UPDATE proprietaires SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->createAppWithForm(['csrf_token' => 'token-valide']);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/corbeille?type=proprietaires');

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSessionWithRole('administrateur')
        );
        $controller->supprimerDefinitivement('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM proprietaires WHERE id = 1');
        $this->assertSame(0, $count);

        $journal = $db->fetchRow('SELECT action, entite, entite_id, utilisateur_id FROM journal_actions');
        $this->assertInstanceOf(Collection::class, $journal);
        $this->assertSame('suppression_definitive', $journal->getData()['action']);
        $this->assertSame(1, (int) $journal->getData()['entite_id']);
        $this->assertSame(1, (int) $journal->getData()['utilisateur_id']);
    }

    public function testShowReturns404ForAnOwnerInTheTrash(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'UPDATE proprietaires SET deleted_at = ? WHERE id = 1',
            ['2026-12-17 10:00:00']
        );

        $app = $this->createAppWithQuery([]);
        $app->expects($this->once())
            ->method('halt')
            ->with(404, 'Propriétaire introuvable.');

        $controller = new ProprietaireController($app, $db, $this->mockSession());
        $controller->show('1');
    }

    /**
     * @return Session&MockObject
     */
    private function mockSessionWithRole(string $role): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['set', 'get', 'delete'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key, mixed $default = null) use ($role): mixed {
                if ($key === 'csrf_token') {
                    return 'token-valide';
                }

                if ($key === 'utilisateur') {
                    return ['id' => 1, 'nom' => 'Rakoto', 'prenom' => 'Jean', 'role' => $role];
                }

                return $default;
            }
        );
        $session->method('set')->willReturnSelf();
        $session->method('delete')->willReturnSelf();

        return $session;
    }

    public function testDeleteRefusesOwnerWithAnimals(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createAppWithForm(['csrf_token' => 'token-valide']);

        $app->expects($this->once())
            ->method('halt')
            ->with(409, 'Impossible de supprimer ce propriétaire : des animaux lui sont associés.');

        $app->expects($this->never())
            ->method('redirect');

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->delete('1');
    }

    public function testExportSendsCsvFileWithAllOwners(): void
    {
        $db = $this->createVetCareDatabase();
        $app = $this->createAppWithQuery([]);

        $response = new Response();
        $app->method('response')->willReturn($response);

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->export();

        $this->assertSame('text/csv; charset=UTF-8', $response->getHeader('Content-Type'));
        $this->assertSame(
            'attachment; filename="proprietaires.csv"',
            $response->getHeader('Content-Disposition')
        );

        $body = $response->getBody();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);

        $lignes = explode("\n", trim(substr($body, 3)));

        $this->assertSame('nom,prenom,telephone,email,adresse,date_creation', $lignes[0]);
        $this->assertCount(2, $lignes);
        $this->assertStringContainsString('Rakoto,Paul,0340000001,paul@test.com,Antananarivo', $body);
    }

    public function testExportAppliesSearchFilter(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'INSERT INTO proprietaires (nom, prenom, telephone, email, adresse)
             VALUES (?, ?, ?, ?, ?)',
            ['Rabe', 'Sophie', '0340000002', 'sophie@test.com', 'Antsirabe']
        );

        $app = $this->createAppWithQuery(['recherche' => 'Paul', 'filtre' => 'tous']);

        $response = new Response();
        $app->method('response')->willReturn($response);

        $controller = new ProprietaireController(
            $app,
            $db,
            $this->mockSession()
        );

        $controller->export();

        $body = $response->getBody();
        $lignes = explode("\n", trim(substr($body, 3)));

        $this->assertCount(2, $lignes);
        $this->assertStringContainsString('Rakoto,Paul', $body);
        $this->assertStringNotContainsString('Rabe,Sophie', $body);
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
            ->addMethods(['render', 'request', 'halt', 'redirect', 'response'])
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
            ->addMethods(['render', 'request', 'halt', 'redirect', 'response'])
            ->getMock();

        $app->method('request')->willReturn($request);

        return $app;
    }

    /**
     * @return Session&MockObject
     */
    private function mockSession(): Session
    {
        $this->sessionStore = [];

        return $this->recordingSession();
    }

    /**
     * @return Session&MockObject
     */
    private function recordingSession(): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['set', 'get', 'delete'])
            ->getMock();

        $session->method('set')->willReturnCallback(
            function (string $key, mixed $value) use ($session): Session {
                $this->sessionStore[$key] = $value;

                return $session;
            }
        );

        $session->method('get')->willReturnCallback(
            function (string $key, mixed $default = null): mixed {
                if (array_key_exists($key, $this->sessionStore)) {
                    return $this->sessionStore[$key];
                }

                return $key === 'csrf_token' ? 'token-valide' : $default;
            }
        );

        $session->method('delete')->willReturnCallback(
            function (string $key) use ($session): Session {
                unset($this->sessionStore[$key]);

                return $session;
            }
        );

        return $session;
    }
}
