<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminController;
use App\Utils\MailSimule;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class AdminControllerTest extends TestCase
{
    use VetCareDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        MailSimule::$repertoire = sys_get_temp_dir() . '/vetcare-mails-admin';
    }

    protected function tearDown(): void
    {
        MailSimule::$repertoire = '';

        $fichier = sys_get_temp_dir() . '/vetcare-mails-admin/mails.log';

        if (is_file($fichier)) {
            unlink($fichier);
        }

        parent::tearDown();
    }

    public function testComptesRejectsNonAdministrator(): void
    {
        $db = $this->createVetCareDatabase();
        $app = $this->createApp();

        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->stringContains('administrateur'));

        $controller = new AdminController($app, $db, $this->mockSession('gestionnaire', 1));
        $controller->comptes();
    }

    public function testComptesListsAccountsWithNormalizedRoles(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addUtilisateur($db, 'Rabe', 'Marie', 'marie.admin@vetcare.test', 'admin');

        $app = $this->createApp();

        $app->expects($this->once())
            ->method('render')
            ->with('admin/comptes', $this->callback(static function (array $data): bool {
                return $data['total'] === 2
                    && count($data['comptes']) === 2
                    && $data['utilisateurId'] === 2
                    && $data['filtre'] === 'tous'
                    && strlen($data['csrfToken']) === 64;
            }));

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 2));
        $controller->comptes();
    }

    public function testComptesFiltersByRole(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addUtilisateur($db, 'Rabe', 'Marie', 'marie.admin@vetcare.test', 'admin');

        $app = $this->createApp(['filtre' => 'gestionnaire']);

        $app->expects($this->once())
            ->method('render')
            ->with('admin/comptes', $this->callback(static function (array $data): bool {
                return $data['total'] === 1 && count($data['comptes']) === 1;
            }));

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 2));
        $controller->comptes();
    }

    public function testCreateCompteRendersTheForm(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp();

        $app->expects($this->once())
            ->method('render')
            ->with('admin/compte_create', $this->callback(static function (array $data): bool {
                return $data['valeurs']['role'] === 'gestionnaire'
                    && $data['erreurs'] === []
                    && strlen($data['csrfToken']) === 64;
            }));

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 2));
        $controller->createCompte();
    }

    public function testStoreCompteRejectsAShortPassword(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp([], $this->formulaire([
            'mot_de_passe' => 'court',
            'confirmation_mot_de_passe' => 'court',
        ]));

        $app->expects($this->once())
            ->method('render')
            ->with('admin/compte_create', $this->callback(static function (array $data): bool {
                return isset($data['erreurs']['mot_de_passe']);
            }));

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 1));
        $controller->storeCompte();
    }

    public function testStoreCompteRejectsADuplicateEmail(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp([], $this->formulaire([
            'email' => 'jean.veto@vetcare.test',
        ]));

        $app->expects($this->once())
            ->method('render')
            ->with('admin/compte_create', $this->callback(static function (array $data): bool {
                return isset($data['erreurs']['email']);
            }));

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 1));
        $controller->storeCompte();
    }

    public function testStoreCompteCreatesTheAccountAndWritesTheJournal(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp([], $this->formulaire([
            'nom' => 'Andry',
            'prenom' => 'Nina',
            'email' => 'nina@vetcare.test',
            'mot_de_passe' => 'motdepasse123',
            'confirmation_mot_de_passe' => 'motdepasse123',
            'role' => 'gestionnaire',
        ]));

        $app->expects($this->once())
            ->method('redirect')
            ->with('/admin/comptes');

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 1));
        $controller->storeCompte();

        $compte = $db->fetchRow('SELECT * FROM utilisateurs WHERE email = ?', ['nina@vetcare.test']);
        $this->assertNotNull($compte);
        $this->assertSame('gestionnaire', $compte->getData()['role']);

        $journal = $db->fetchRow(
            'SELECT * FROM journal_actions WHERE action = ?',
            ['compte_creation']
        );
        $this->assertNotNull($journal);
    }

    public function testUpdateCompteRefusesToChangeOwnRole(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addUtilisateur($db, 'Rabe', 'Marie', 'marie.admin@vetcare.test', 'admin');

        $app = $this->createApp([], [
            'csrf_token' => 'jeton',
            'nom' => 'Rabe',
            'prenom' => 'Marie',
            'email' => 'marie.admin@vetcare.test',
            'role' => 'gestionnaire',
        ]);

        $app->expects($this->once())
            ->method('render')
            ->with('admin/compte_edit', $this->callback(static function (array $data): bool {
                return isset($data['erreurs']['role']);
            }));

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 2));
        $controller->updateCompte('2');
    }

    public function testDeleteCompteRefusesToDeleteOwnAccount(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addUtilisateur($db, 'Rabe', 'Marie', 'marie.admin@vetcare.test', 'admin');

        $app = $this->createApp([], ['csrf_token' => 'jeton']);

        $app->expects($this->once())
            ->method('halt')
            ->with(409, $this->stringContains('propre compte'));

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 2));
        $controller->deleteCompte('2');
    }

    public function testDeleteCompteRefusesAnAccountWithConsultations(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1);

        $app = $this->createApp([], ['csrf_token' => 'jeton']);

        $app->expects($this->once())
            ->method('halt')
            ->with(409, $this->stringContains('consultations'));

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 2));
        $controller->deleteCompte('1');
    }

    public function testDeleteCompteRemovesTheAccountAndWritesTheJournal(): void
    {
        $db = $this->createVetCareDatabase();
        $id = $this->addUtilisateur($db, 'Zafy', 'Andry', 'andry@vetcare.test', 'gestionnaire');

        $app = $this->createApp([], ['csrf_token' => 'jeton']);

        $app->expects($this->once())
            ->method('redirect')
            ->with('/admin/comptes');

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 1));
        $controller->deleteCompte((string) $id);

        $compte = $db->fetchRow('SELECT * FROM utilisateurs WHERE id = ?', [$id]);
        $this->assertNull($compte);

        $journal = $db->fetchRow(
            'SELECT * FROM journal_actions WHERE action = ?',
            ['compte_suppression']
        );
        $this->assertNotNull($journal);
    }

    public function testJournalListsActionsAndFiltersByModule(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'INSERT INTO journal_actions (utilisateur_id, action, entite, entite_id, details)
             VALUES (?, ?, ?, ?, ?)',
            [1, 'corbeille', 'animal', 1, 'Animal : Milo']
        );
        $db->runQuery(
            'INSERT INTO journal_actions (utilisateur_id, action, entite, entite_id, details)
             VALUES (?, ?, ?, ?, ?)',
            [1, 'corbeille', 'proprietaire', 1, 'Propriétaire : Rakoto']
        );

        $app = $this->createApp(['module' => 'animaux']);

        $app->expects($this->once())
            ->method('render')
            ->with('admin/journal', $this->callback(static function (array $data): bool {
                return $data['total'] === 1
                    && count($data['lignes']) === 1
                    && $data['module'] === 'animaux';
            }));

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 1));
        $controller->journal();
    }

    public function testJournalModuleConnexionsKeepsOnlyLogins(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'INSERT INTO journal_actions (utilisateur_id, action, entite, entite_id, details)
             VALUES (?, ?, ?, ?, ?)',
            [1, 'connexion', 'utilisateur', 1, 'Connexion réussie']
        );
        $db->runQuery(
            'INSERT INTO journal_actions (utilisateur_id, action, entite, entite_id, details)
             VALUES (?, ?, ?, ?, ?)',
            [1, 'corbeille', 'animal', 1, 'Animal : Milo']
        );

        $app = $this->createApp(['module' => 'connexions']);

        $app->expects($this->once())
            ->method('render')
            ->with('admin/journal', $this->callback(static function (array $data): bool {
                return $data['total'] === 1
                    && count($data['lignes']) === 1
                    && $data['module'] === 'connexions';
            }));

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 1));
        $controller->journal();
    }

    public function testJournalIncludesStockMovements(): void
    {
        $db = $this->createVetCareDatabase();
        $medicamentId = $this->addMedicament($db);
        $this->addMouvementStock($db, $medicamentId, 1, 'sortie', 3);

        $db->runQuery(
            'INSERT INTO journal_actions (utilisateur_id, action, entite, entite_id, details)
             VALUES (?, ?, ?, ?, ?)',
            [1, 'corbeille', 'animal', 1, 'Animal : Milo']
        );

        $app = $this->createApp();

        $app->expects($this->once())
            ->method('render')
            ->with('admin/journal', $this->callback(static function (array $data): bool {
                $lignes = $data['lignes'];

                if (!is_array($lignes) || count($lignes) !== 2) {
                    return false;
                }

                $origines = array_map(
                    static function ($ligne): string {
                        return $ligne instanceof Collection
                            ? (string) $ligne->getData()['origine']
                            : '';
                    },
                    $lignes
                );

                return $data['total'] === 2
                    && in_array('stock', $origines, true)
                    && in_array('journal', $origines, true);
            }));

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 1));
        $controller->journal();
    }

    public function testJournalFiltersStockMovementsByAction(): void
    {
        $db = $this->createVetCareDatabase();
        $medicamentId = $this->addMedicament($db);
        $this->addMouvementStock($db, $medicamentId, 1, 'entree', 5);

        $app = $this->createApp(['action' => 'entree_stock']);

        $app->expects($this->once())
            ->method('render')
            ->with('admin/journal', $this->callback(static function (array $data): bool {
                return $data['total'] === 1 && count($data['lignes']) === 1;
            }));

        $controller = new AdminController($app, $db, $this->mockSession('administrateur', 1));
        $controller->journal();
    }

    /**
     * @param array<string, string> $surcharges
     * @return array<string, string>
     */
    private function formulaire(array $surcharges): array
    {
        return array_merge([
            'csrf_token' => 'jeton',
            'nom' => 'Andry',
            'prenom' => 'Nina',
            'email' => 'nina@vetcare.test',
            'mot_de_passe' => 'motdepasse123',
            'confirmation_mot_de_passe' => 'motdepasse123',
            'role' => 'gestionnaire',
        ], $surcharges);
    }

    private function addUtilisateur(
        SimplePdo $db,
        string $nom,
        string $prenom,
        string $email,
        string $role
    ): int {
        $db->runQuery(
            'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, ?)',
            [$nom, $prenom, $email, 'hash', $role]
        );

        return (int) $db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $form
     * @return Engine&MockObject
     */
    private function createApp(array $query = [], array $form = []): Engine
    {
        $request = new Request();
        $request->query = new Collection($query);
        $request->data = new Collection($form);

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
    private function mockSession(string $role, int $id): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) use ($role, $id) {
                if ($key === 'utilisateur') {
                    return ['id' => $id, 'nom' => 'Test', 'prenom' => 'Admin', 'role' => $role];
                }

                if ($key === 'csrf_token') {
                    return 'jeton';
                }

                return null;
            }
        );
        $session->method('set')->willReturnSelf();
        $session->method('delete')->willReturnSelf();

        return $session;
    }
}
