<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfilController;
use App\Utils\MailSimule;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class ProfilControllerTest extends TestCase
{
    use VetCareDatabase;

    private string $repertoireMails = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->repertoireMails = sys_get_temp_dir() . '/vetcare-mails-profil-' . bin2hex(random_bytes(6));
        MailSimule::$repertoire = $this->repertoireMails;
    }

    protected function tearDown(): void
    {
        MailSimule::$repertoire = '';

        if (is_dir($this->repertoireMails)) {
            $fichier = $this->repertoireMails . '/mails.log';

            if (is_file($fichier)) {
                unlink($fichier);
            }

            rmdir($this->repertoireMails);
        }

        parent::tearDown();
    }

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

    public function testUpdateInfosRejectsInvalidCsrfToken(): void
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

        $controller->updateInfos();

        $utilisateur = $db->fetchRow(
            'SELECT nom FROM utilisateurs WHERE id = ?',
            [1]
        );

        $this->assertNotNull($utilisateur);
        $donneesUtilisateur = $utilisateur->getData();
        $this->assertSame('Rakoto', $donneesUtilisateur['nom']);
    }

    public function testUpdateInfosCannotChangeUserRole(): void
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
        $controller->updateInfos();

        $resultat = $db->fetchRow(
            'SELECT nom, prenom, email, email_en_attente, role FROM utilisateurs WHERE id = ?',
            [1]
        );

        $this->assertNotNull($resultat);
        $utilisateur = $resultat->getData();

        $this->assertSame('NouveauNom', $utilisateur['nom']);
        $this->assertSame('NouveauPrenom', $utilisateur['prenom']);
        $this->assertSame('jean.veto@vetcare.test', $utilisateur['email']);
        $this->assertSame('nouveau@vetcare.test', $utilisateur['email_en_attente']);
        $this->assertSame('veterinaire', $utilisateur['role']);
    }

    public function testUpdateInfosDoesNotTouchPassword(): void
    {
        $db = $this->createVetCareDatabase();

        $avant = $db->fetchRow('SELECT mot_de_passe FROM utilisateurs WHERE id = ?', [1]);
        $this->assertNotNull($avant);
        $hashAvant = (string) $avant->getData()['mot_de_passe'];

        // Formulaire "infos" : aucun champ de mot de passe.
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'token-valide',
            'nom' => 'Rakoto',
            'prenom' => 'Jean',
            'email' => 'jean.veto@vetcare.test',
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
            ->method('redirect')
            ->with('/profil');

        $app->expects($this->never())
            ->method('halt');

        $controller = new ProfilController($app, $db, $session);
        $controller->updateInfos();

        $apres = $db->fetchRow('SELECT mot_de_passe FROM utilisateurs WHERE id = ?', [1]);
        $this->assertNotNull($apres);
        $this->assertSame($hashAvant, (string) $apres->getData()['mot_de_passe']);
    }

    public function testUpdateInfosNewEmailWaitsForConfirmation(): void
    {
        $db = $this->createVetCareDatabase();

        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'token-valide',
            'nom' => 'Rakoto',
            'prenom' => 'Jean',
            'email' => 'nouveau@vetcare.test',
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
            ->method('redirect')
            ->with('/profil');

        $controller = new ProfilController($app, $db, $session);
        $controller->updateInfos();

        $ligne = $db->fetchRow('SELECT email, email_en_attente FROM utilisateurs WHERE id = ?', [1]);
        $this->assertNotNull($ligne);

        $donnees = $ligne->getData();
        $this->assertSame('jean.veto@vetcare.test', $donnees['email']);
        $this->assertSame('nouveau@vetcare.test', $donnees['email_en_attente']);

        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM jetons_verification_email'));
        $this->assertFileExists($this->repertoireMails . '/mails.log');
        $this->assertStringContainsString(
            'verifier-email/',
            (string) file_get_contents($this->repertoireMails . '/mails.log')
        );
    }

    public function testRenvoyerVerificationEnvoieUnLienVersLAdresseActuelle(): void
    {
        $db = $this->createVetCareDatabase();

        $request = new Request();
        $request->data = new Collection(['csrf_token' => 'token-valide']);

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
            ->method('redirect')
            ->with('/profil');

        $controller = new ProfilController($app, $db, $session);
        $controller->renvoyerVerification();

        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM jetons_verification_email'));
        $this->assertStringContainsString(
            'jean.veto@vetcare.test',
            (string) file_get_contents($this->repertoireMails . '/mails.log')
        );
    }

    public function testUpdateMotDePasseRejectsIncompletePasswordChange(): void
    {
        $db = $this->createVetCareDatabase();

        $hash = password_hash('ancien123', PASSWORD_DEFAULT);
        $db->update('utilisateurs', ['mot_de_passe' => $hash], 'id = ?', [1]);

        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'token-valide',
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
            ->onlyMethods(['get', 'set', 'regenerate'])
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
        $controller->updateMotDePasse();
    }

    public function testUpdateMotDePasseChangesPasswordWithoutInfoFields(): void
    {
        $db = $this->createVetCareDatabase();

        $db->update(
            'utilisateurs',
            ['mot_de_passe' => password_hash('ancien123', PASSWORD_DEFAULT)],
            'id = ?',
            [1]
        );

        $avant = $db->fetchRow('SELECT nom, email FROM utilisateurs WHERE id = ?', [1]);
        $this->assertNotNull($avant);
        $avantDonnees = $avant->getData();

        // Formulaire "mot de passe" : aucun champ d'informations personnelles.
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => 'token-valide',
            'ancien_mot_de_passe' => 'ancien123',
            'nouveau_mot_de_passe' => 'nouveau123',
            'confirmation_mot_de_passe' => 'nouveau123',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'halt', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($request);

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'regenerate'])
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
            ->method('regenerate');

        $app->expects($this->once())
            ->method('redirect')
            ->with('/profil');

        $controller = new ProfilController($app, $db, $session);
        $controller->updateMotDePasse();

        $apres = $db->fetchRow(
            'SELECT mot_de_passe, nom, email FROM utilisateurs WHERE id = ?',
            [1]
        );

        $this->assertNotNull($apres);
        $apresDonnees = $apres->getData();

        $this->assertTrue(password_verify('nouveau123', (string) $apresDonnees['mot_de_passe']));
        $this->assertSame($avantDonnees['nom'], $apresDonnees['nom']);
        $this->assertSame($avantDonnees['email'], $apresDonnees['email']);
    }
}
