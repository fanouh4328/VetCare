<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfilController;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class ProfilControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testIndexDisplaysConnectedUserProfile(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'halt', 'redirect'])
            ->getMock();

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();

        $session->method('get')
            ->willReturnCallback(
                static function (string $key) {
                    if ($key === 'utilisateur') {
                        return ['id' => 1];
                    }

                    return null;
                }
            );

        $session->expects($this->once())
            ->method('set')
            ->with('csrf_token', $this->callback(
                static fn (string $token): bool => strlen($token) === 64
            ));

        $app->expects($this->once())
            ->method('render')
            ->with('profil/index', $this->callback(
                static function (array $data): bool {
                    return $data['utilisateur']['nom'] === 'Rakoto'
                        && $data['utilisateur']['prenom'] === 'Jean'
                        && $data['utilisateur']['email'] === 'jean.veto@vetcare.test'
                        && strlen($data['csrfToken']) === 64;
                }
            ));

        $controller = new ProfilController($app, $db, $session);

        $controller->index();
    }

    public function testIndexRedirectsToLoginWhenUserIsNotConnected(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'halt', 'redirect'])
            ->getMock();

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();

        $session->method('get')->willReturn(null);

        $app->expects($this->once())
            ->method('redirect')
            ->with('/login');

        $app->expects($this->never())
            ->method('render');

        $controller = new ProfilController($app, $db, $session);

        $controller->index();
    }

    public function testUpdateRejectsInvalidCsrfToken(): void
    {
        $db = $this->createVetCareDatabase();

        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'token-diso',
            'nom' => 'Nouveau nom',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'halt', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('request')
            ->willReturn($request);

        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Requête invalide.');

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();

        $session->method('get')
            ->willReturnCallback(
                static function (string $key) {
                    return $key === 'csrf_token' ? 'token-valide' : null;
                }
            );

        $controller = new ProfilController($app, $db, $session);

        $controller->update();

        $utilisateur = $db->fetchRow(
            'SELECT nom FROM utilisateurs WHERE id = ?',
            [1]
        );

        $this->assertNotNull($utilisateur);
        $donneesUtilisateur = $utilisateur->getData();
        $this->assertSame('Rakoto', $donneesUtilisateur['nom']);
    }

    public function testUpdateCannotChangeUserRole(): void
    {
        $db = $this->createVetCareDatabase();

        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'token-valide',
            'nom' => 'NouveauNom',
            'prenom' => 'NouveauPrenom',
            'email' => 'nouveau@vetcare.test',
            'role' => 'administrateur',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'halt', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($request);

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) {
                if ($key === 'csrf_token') {
                    return 'token-valide';
                }

                if ($key === 'utilisateur') {
                    return ['id' => 1];
                }

                return null;
            }
        );

        $session->expects($this->once())
            ->method('set')
            ->with('utilisateur', $this->callback(
                static function (array $utilisateur): bool {
                    return $utilisateur['nom'] === 'NouveauNom'
                        && $utilisateur['prenom'] === 'NouveauPrenom'
                        && $utilisateur['role'] === 'veterinaire';
                }
            ));

        $app->expects($this->once())
            ->method('redirect')
            ->with('/profil');

        $controller = new ProfilController($app, $db, $session);
        $controller->update();

        $resultat = $db->fetchRow(
            'SELECT nom, prenom, email, role FROM utilisateurs WHERE id = ?',
            [1]
        );

        $this->assertNotNull($resultat);
        $utilisateur = $resultat->getData();

        $this->assertSame('NouveauNom', $utilisateur['nom']);
        $this->assertSame('NouveauPrenom', $utilisateur['prenom']);
        $this->assertSame('nouveau@vetcare.test', $utilisateur['email']);
        $this->assertSame('veterinaire', $utilisateur['role']);
    }

    public function testUpdateRejectsIncompletePasswordChange(): void
    {
        $db = $this->createVetCareDatabase();

        $hash = password_hash('ancien123', PASSWORD_DEFAULT);
        $db->update('utilisateurs', ['mot_de_passe' => $hash], 'id = ?', [1]);

        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'token-valide',
            'nom' => 'Rakoto',
            'prenom' => 'Jean',
            'email' => 'jean.veto@vetcare.test',
            'ancien_mot_de_passe' => 'ancien123',
            'nouveau_mot_de_passe' => '',
            'confirmation_mot_de_passe' => '',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'halt', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($request);

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) {
                if ($key === 'csrf_token') {
                    return 'token-valide';
                }

                if ($key === 'utilisateur') {
                    return ['id' => 1];
                }

                return null;
            }
        );

        $app->expects($this->once())
            ->method('halt')
            ->with(400, 'Veuillez remplir les trois champs du mot de passe.');

        $app->expects($this->never())
            ->method('redirect');

        $controller = new ProfilController($app, $db, $session);
        $controller->update();
    }
}
