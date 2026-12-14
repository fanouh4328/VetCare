<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\PreferencesController;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class PreferencesControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testIndexShowsTheSavedPreferences(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'INSERT INTO preferences_utilisateur (utilisateur_id, langue, notifications) VALUES (?, ?, ?)',
            [1, 'mg', 0]
        );

        $app = $this->createApp();
        $app->expects($this->once())
            ->method('render')
            ->with('preferences/index', $this->callback(static function (array $data): bool {
                return $data['langue'] === 'mg'
                    && $data['notifications'] === false
                    && is_string($data['csrfToken']);
            }));

        $controller = new PreferencesController($app, $db, $this->mockSession());
        $controller->index();
    }

    public function testEnregistrerSavesThePreferences(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'langue' => 'mg',
            'notifications' => '1',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/preferences');

        $controller = new PreferencesController($app, $db, $this->mockSession());
        $controller->enregistrer();

        $this->assertSame('mg', $db->fetchField(
            'SELECT langue FROM preferences_utilisateur WHERE utilisateur_id = 1'
        ));
        $this->assertSame(1, (int) $db->fetchField(
            'SELECT notifications FROM preferences_utilisateur WHERE utilisateur_id = 1'
        ));
    }

    public function testEnregistrerAcceptsTheEnglishAndSpanishLanguages(): void
    {
        foreach (['en', 'es'] as $langue) {
            $db = $this->createVetCareDatabase();

            $app = $this->createApp();
            $app->method('request')->willReturn($this->requestWith([
                'csrf_token' => 'token',
                'langue' => $langue,
            ]));
            $app->expects($this->once())
                ->method('redirect')
                ->with('/preferences');

            $controller = new PreferencesController($app, $db, $this->mockSession());
            $controller->enregistrer();

            $this->assertSame($langue, $db->fetchField(
                'SELECT langue FROM preferences_utilisateur WHERE utilisateur_id = 1'
            ));
        }
    }

    public function testEnregistrerReplacesThePreviousPreferences(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            'INSERT INTO preferences_utilisateur (utilisateur_id, langue, notifications) VALUES (?, ?, ?)',
            [1, 'mg', 1]
        );

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'langue' => 'fr',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/preferences');

        $controller = new PreferencesController($app, $db, $this->mockSession());
        $controller->enregistrer();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM preferences_utilisateur');
        $this->assertSame(1, $count);
        $this->assertSame('fr', $db->fetchField(
            'SELECT langue FROM preferences_utilisateur WHERE utilisateur_id = 1'
        ));
        $this->assertSame(0, (int) $db->fetchField(
            'SELECT notifications FROM preferences_utilisateur WHERE utilisateur_id = 1'
        ));
    }

    public function testEnregistrerRefusesAnInvalidCsrfToken(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp();
        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'faux-token',
            'langue' => 'mg',
        ]));
        $app->expects($this->once())->method('halt')->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new PreferencesController($app, $db, $this->mockSession());
        $controller->enregistrer();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM preferences_utilisateur');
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
    private function mockSession(): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();

        $session->method('get')->willReturnCallback(static function (string $key) {
            if ($key === 'csrf_token') {
                return 'token';
            }

            if ($key === 'utilisateur') {
                return ['id' => 1, 'nom' => 'Rakoto', 'prenom' => 'Jean', 'role' => 'veterinaire'];
            }

            return null;
        });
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
