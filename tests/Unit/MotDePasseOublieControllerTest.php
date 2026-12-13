<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\MotDePasseOublieController;
use App\Utils\MailSimule;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class MotDePasseOublieControllerTest extends TestCase
{
    use VetCareDatabase;

    private string $repertoireMails = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->repertoireMails = sys_get_temp_dir() . '/vetcare-mails-' . bin2hex(random_bytes(6));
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

    public function testDemandeAvecAdresseInconnueDonneLeMemeMessageEtNeCreeAucunJeton(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'email' => 'inconnu@vetcare.test',
        ]);

        $app->expects($this->once())
            ->method('render')
            ->with('auth/mot_de_passe_oublie', $this->callback(static function (array $data): bool {
                return is_string($data['message'])
                    && str_contains($data['message'], 'Si cette adresse existe');
            }));

        $controller = new MotDePasseOublieController($app, $db, $this->mockSession());
        $controller->envoyer();

        $this->assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM jetons_mot_de_passe'));
        $this->assertFileDoesNotExist($this->repertoireMails . '/mails.log');
    }

    public function testDemandeConnueCreeUnJetonQuiExpireDansUneHeure(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'email' => 'jean.veto@vetcare.test',
        ]);

        $app->expects($this->once())
            ->method('render')
            ->with('auth/mot_de_passe_oublie', $this->callback(static function (array $data): bool {
                return is_string($data['message']);
            }));

        $controller = new MotDePasseOublieController($app, $db, $this->mockSession());
        $controller->envoyer();

        $ligne = $db->fetchRow('SELECT * FROM jetons_mot_de_passe');

        $this->assertInstanceOf(Collection::class, $ligne);
        $donnees = $ligne->getData();
        $this->assertSame(1, (int) $donnees['utilisateur_id']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $donnees['jeton_hash']);
        $this->assertNull($donnees['utilise_at']);

        $expire = strtotime((string) $donnees['expire_at']);
        $this->assertNotFalse($expire);
        $this->assertGreaterThan(time() + 3000, $expire);

        $this->assertFileExists($this->repertoireMails . '/mails.log');
        $this->assertStringContainsString('reinitialiser/', (string) file_get_contents($this->repertoireMails . '/mails.log'));

        $journal = $db->fetchRow('SELECT action FROM journal_actions');
        $this->assertInstanceOf(Collection::class, $journal);
        $this->assertSame('mot_de_passe_demande', $journal->getData()['action']);
    }

    public function testQuatreDemandesRapprocheesNeCreentQueTroisJetons(): void
    {
        $db = $this->createVetCareDatabase();

        for ($i = 0; $i < 4; $i++) {
            $app = $this->createApp([
                'csrf_token' => 'jeton',
                'email' => 'jean.veto@vetcare.test',
            ]);
            $app->method('render');

            $controller = new MotDePasseOublieController($app, $db, $this->mockSession());
            $controller->envoyer();
        }

        $this->assertSame(3, (int) $db->fetchField('SELECT COUNT(*) FROM jetons_mot_de_passe'));
    }

    public function testJetonExpireEstRefuse(): void
    {
        $db = $this->createVetCareDatabase();
        $jeton = $this->nouveauJeton();
        $this->insererJeton($db, $jeton, date('Y-m-d H:i:s', time() - 60));

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'mot_de_passe' => 'nouveau123',
            'confirmation_mot_de_passe' => 'nouveau123',
        ]);

        $app->expects($this->once())
            ->method('render')
            ->with('auth/mot_de_passe_invalide', $this->callback(static function (array $data): bool {
                return is_string($data['message']);
            }));

        $controller = new MotDePasseOublieController($app, $db, $this->mockSession());
        $controller->reinitialiser($jeton);

        $this->assertSame('hash', $db->fetchField('SELECT mot_de_passe FROM utilisateurs WHERE id = 1'));
    }

    public function testJetonDejaUtiliseEstRefuse(): void
    {
        $db = $this->createVetCareDatabase();
        $jeton = $this->nouveauJeton();
        $this->insererJeton($db, $jeton, date('Y-m-d H:i:s', time() + 3600), date('Y-m-d H:i:s'));

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'mot_de_passe' => 'nouveau123',
            'confirmation_mot_de_passe' => 'nouveau123',
        ]);

        $app->expects($this->once())
            ->method('render')
            ->with('auth/mot_de_passe_invalide', $this->isType('array'));

        $controller = new MotDePasseOublieController($app, $db, $this->mockSession());
        $controller->reinitialiser($jeton);

        $this->assertSame('hash', $db->fetchField('SELECT mot_de_passe FROM utilisateurs WHERE id = 1'));
    }

    public function testReinitialisationEnregistreLeMotDePasseEtFermeLeJeton(): void
    {
        $db = $this->createVetCareDatabase();
        $jeton = $this->nouveauJeton();
        $this->insererJeton($db, $jeton, date('Y-m-d H:i:s', time() + 3600));

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'mot_de_passe' => 'nouveau123',
            'confirmation_mot_de_passe' => 'nouveau123',
        ]);

        $app->expects($this->once())
            ->method('render')
            ->with('auth/mot_de_passe_reinitialise', $this->isType('array'));

        $controller = new MotDePasseOublieController($app, $db, $this->mockSession());
        $controller->reinitialiser($jeton);

        $hash = (string) $db->fetchField('SELECT mot_de_passe FROM utilisateurs WHERE id = 1');
        $this->assertTrue(password_verify('nouveau123', $hash));

        $utiliseAt = $db->fetchField('SELECT utilise_at FROM jetons_mot_de_passe');
        $this->assertNotNull($utiliseAt);

        $journal = $db->fetchRow('SELECT action FROM journal_actions WHERE action = ?', ['mot_de_passe_reinitialise']);
        $this->assertNotNull($journal);
    }

    public function testMotDePasseTropCourtEstRefuse(): void
    {
        $db = $this->createVetCareDatabase();
        $jeton = $this->nouveauJeton();
        $this->insererJeton($db, $jeton, date('Y-m-d H:i:s', time() + 3600));

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'mot_de_passe' => 'court',
            'confirmation_mot_de_passe' => 'court',
        ]);

        $app->expects($this->once())
            ->method('render')
            ->with('auth/reinitialiser', $this->callback(static function (array $data) use ($jeton): bool {
                return is_string($data['error'])
                    && $data['jeton'] === $jeton;
            }));

        $controller = new MotDePasseOublieController($app, $db, $this->mockSession());
        $controller->reinitialiser($jeton);

        $this->assertSame('hash', $db->fetchField('SELECT mot_de_passe FROM utilisateurs WHERE id = 1'));
    }

    public function testJetonCsrfInvalideEstRefuse(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp([
            'csrf_token' => 'mauvais',
            'email' => 'jean.veto@vetcare.test',
        ]);

        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->stringContains('invalide'));

        $controller = new MotDePasseOublieController($app, $db, $this->mockSession());
        $controller->envoyer();
    }

    private function nouveauJeton(): string
    {
        return bin2hex(random_bytes(32));
    }

    private function insererJeton(\flight\database\SimplePdo $db, string $jeton, string $expireAt, ?string $utiliseAt = null): void
    {
        $db->runQuery(
            'INSERT INTO jetons_mot_de_passe (utilisateur_id, jeton_hash, email, expire_at, utilise_at, date_creation)
             VALUES (?, ?, ?, ?, ?, ?)',
            [1, hash('sha256', $jeton), 'jean.veto@vetcare.test', $expireAt, $utiliseAt, date('Y-m-d H:i:s')]
        );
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
    private function mockSession(): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete', 'clear', 'commit', 'regenerate'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) {
                return $key === 'csrf_token' ? 'jeton' : null;
            }
        );
        $session->method('set')->willReturnSelf();
        $session->method('delete')->willReturnSelf();
        $session->method('clear')->willReturnSelf();
        $session->method('regenerate')->willReturnSelf();

        return $session;
    }
}
