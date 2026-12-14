<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class AuthControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testLoginWritesAConnexionInTheJournal(): void
    {
        $db = $this->createVetCareDatabase();
        $db->runQuery(
            'UPDATE utilisateurs SET mot_de_passe = ? WHERE id = 1',
            [password_hash('password123', PASSWORD_DEFAULT)]
        );

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'email' => 'jean.veto@vetcare.test',
            'mot_de_passe' => 'password123',
        ]);

        $app->expects($this->once())
            ->method('redirect')
            ->with('/');

        $controller = new AuthController($app, $db, $this->mockSession(false));
        $controller->login();

        $ligne = $db->fetchRow('SELECT * FROM journal_actions WHERE action = ?', ['connexion']);
        $this->assertNotNull($ligne);
        $this->assertSame(1, (int) $ligne->getData()['utilisateur_id']);
    }

    public function testLoginSavesTheLanguageChosenOnTheLoginPage(): void
    {
        $db = $this->createVetCareDatabase();
        $db->runQuery(
            'UPDATE utilisateurs SET mot_de_passe = ? WHERE id = 1',
            [password_hash('password123', PASSWORD_DEFAULT)]
        );

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'email' => 'jean.veto@vetcare.test',
            'mot_de_passe' => 'password123',
            'langue' => 'mg',
        ]);

        $app->expects($this->once())
            ->method('redirect')
            ->with('/');

        $controller = new AuthController($app, $db, $this->mockSession(false));
        $controller->login();

        $langue = $db->fetchField(
            'SELECT langue FROM preferences_utilisateur WHERE utilisateur_id = 1'
        );
        $this->assertSame('mg', $langue);
    }

    public function testLoginRefusedWritesNoJournalLine(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'email' => 'jean.veto@vetcare.test',
            'mot_de_passe' => 'mauvais',
        ]);

        $app->expects($this->once())
            ->method('render')
            ->with('auth/login', $this->callback(static function (array $data): bool {
                return isset($data['error']);
            }));

        $controller = new AuthController($app, $db, $this->mockSession(false));
        $controller->login();

        $ligne = $db->fetchRow('SELECT * FROM journal_actions WHERE action = ?', ['connexion']);
        $this->assertNull($ligne);
    }

    public function testLogoutWritesADeconnexionInTheJournal(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp(['csrf_token' => 'jeton']);

        $app->expects($this->once())
            ->method('redirect')
            ->with('/login');

        $controller = new AuthController($app, $db, $this->mockSession(true));
        $controller->logout();

        $ligne = $db->fetchRow('SELECT * FROM journal_actions WHERE action = ?', ['deconnexion']);
        $this->assertNotNull($ligne);
        $this->assertSame(1, (int) $ligne->getData()['utilisateur_id']);
    }

    /**
     * @param array<string, mixed> $form
     * @return Engine&MockObject
     */
    private function createApp(array $form): Engine
    {
        $request = new Request();
        $request->query = new Collection([]);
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
    private function mockSession(bool $connecte): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete', 'clear', 'commit', 'regenerate'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) use ($connecte) {
                if ($key === 'csrf_token') {
                    return 'jeton';
                }

                if ($key === 'utilisateur' && $connecte) {
                    return ['id' => 1, 'nom' => 'Rakoto', 'prenom' => 'Jean', 'role' => 'gestionnaire'];
                }

                return null;
            }
        );
        $session->method('set')->willReturnSelf();
        $session->method('delete')->willReturnSelf();
        $session->method('clear')->willReturnSelf();
        $session->method('regenerate')->willReturnSelf();

        return $session;
    }
}
