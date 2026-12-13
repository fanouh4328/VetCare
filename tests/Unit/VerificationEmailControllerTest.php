<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\VerificationEmailController;
use App\Utils\MailSimule;
use App\Utils\VerificationEmail;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class VerificationEmailControllerTest extends TestCase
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

    public function testDemandeCreeUnJetonEtEnvoieLeLien(): void
    {
        $db = $this->createVetCareDatabase();

        VerificationEmail::demander($db, 'http://vetcare.test', 1, 'jean.veto@vetcare.test', 1);

        $ligne = $db->fetchRow('SELECT * FROM jetons_verification_email');

        $this->assertInstanceOf(Collection::class, $ligne);
        $donnees = $ligne->getData();

        $this->assertSame(1, (int) $donnees['utilisateur_id']);
        $this->assertSame('jean.veto@vetcare.test', $donnees['email']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $donnees['jeton_hash']);
        $this->assertNull($donnees['utilise_at']);

        $expire = strtotime((string) $donnees['expire_at']);
        $this->assertNotFalse($expire);
        $this->assertGreaterThan(time() + 80000, $expire);

        $this->assertFileExists($this->repertoireMails . '/mails.log');
        $this->assertStringContainsString(
            'http://vetcare.test/verifier-email/',
            (string) file_get_contents($this->repertoireMails . '/mails.log')
        );

        $journal = $db->fetchRow('SELECT action FROM journal_actions');
        $this->assertInstanceOf(Collection::class, $journal);
        $this->assertSame('email_verification_demande', $journal->getData()['action']);
    }

    public function testDemandeFermeLesAnciensJetonsDuCompte(): void
    {
        $db = $this->createVetCareDatabase();

        VerificationEmail::demander($db, 'http://vetcare.test', 1, 'jean.veto@vetcare.test', 1);
        VerificationEmail::demander($db, 'http://vetcare.test', 1, 'jean.veto@vetcare.test', 1);

        $this->assertSame(2, (int) $db->fetchField('SELECT COUNT(*) FROM jetons_verification_email'));
        $this->assertSame(
            1,
            (int) $db->fetchField('SELECT COUNT(*) FROM jetons_verification_email WHERE utilise_at IS NULL')
        );
    }

    public function testConfirmationMarqueLeCompteVerifie(): void
    {
        $db = $this->createVetCareDatabase();
        $jeton = $this->nouveauJeton();
        $this->insererJeton($db, $jeton, 'jean.veto@vetcare.test', date('Y-m-d H:i:s', time() + 3600));

        $app = $this->createApp();

        $app->expects($this->once())
            ->method('render')
            ->with('auth/email_verification', $this->callback(static function (array $data): bool {
                return $data['succes'] === true
                    && is_string($data['message'])
                    && str_contains($data['message'], 'confirmée');
            }));

        $controller = new VerificationEmailController($app, $db);
        $controller->confirmer($jeton);

        $this->assertNotNull($db->fetchField('SELECT email_verifie_at FROM utilisateurs WHERE id = 1'));
        $this->assertNotNull($db->fetchField('SELECT utilise_at FROM jetons_verification_email'));

        $journal = $db->fetchRow('SELECT action FROM journal_actions WHERE action = ?', ['email_verifie']);
        $this->assertNotNull($journal);
    }

    public function testConfirmationRemplaceLAdresseEnAttente(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            "UPDATE utilisateurs SET email_en_attente = 'nouvelle@vetcare.test' WHERE id = 1"
        );

        $jeton = $this->nouveauJeton();
        $this->insererJeton($db, $jeton, 'nouvelle@vetcare.test', date('Y-m-d H:i:s', time() + 3600));

        $app = $this->createApp();
        $app->method('render');

        $controller = new VerificationEmailController($app, $db);
        $controller->confirmer($jeton);

        $ligne = $db->fetchRow('SELECT email, email_en_attente, email_verifie_at FROM utilisateurs WHERE id = 1');
        $this->assertInstanceOf(Collection::class, $ligne);

        $donnees = $ligne->getData();
        $this->assertSame('nouvelle@vetcare.test', $donnees['email']);
        $this->assertNull($donnees['email_en_attente']);
        $this->assertNotNull($donnees['email_verifie_at']);
    }

    public function testJetonExpireEstRefuse(): void
    {
        $db = $this->createVetCareDatabase();
        $jeton = $this->nouveauJeton();
        $this->insererJeton($db, $jeton, 'jean.veto@vetcare.test', date('Y-m-d H:i:s', time() - 60));

        $app = $this->createApp();

        $app->expects($this->once())
            ->method('render')
            ->with('auth/email_verification', $this->callback(static function (array $data): bool {
                return $data['succes'] === false;
            }));

        $controller = new VerificationEmailController($app, $db);
        $controller->confirmer($jeton);

        $this->assertNull($db->fetchField('SELECT email_verifie_at FROM utilisateurs WHERE id = 1'));
    }

    public function testJetonDejaUtiliseEstRefuse(): void
    {
        $db = $this->createVetCareDatabase();
        $jeton = $this->nouveauJeton();
        $this->insererJeton(
            $db,
            $jeton,
            'jean.veto@vetcare.test',
            date('Y-m-d H:i:s', time() + 3600),
            date('Y-m-d H:i:s')
        );

        $app = $this->createApp();

        $app->expects($this->once())
            ->method('render')
            ->with('auth/email_verification', $this->callback(static function (array $data): bool {
                return $data['succes'] === false;
            }));

        $controller = new VerificationEmailController($app, $db);
        $controller->confirmer($jeton);

        $this->assertNull($db->fetchField('SELECT email_verifie_at FROM utilisateurs WHERE id = 1'));
    }

    public function testAdresseDejaUtiliseeParUnAutreCompteEstRefusee(): void
    {
        $db = $this->createVetCareDatabase();

        $db->runQuery(
            "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role)
             VALUES ('Rabe', 'Marie', 'occupee@vetcare.test', 'hash', 'gestionnaire')"
        );

        $jeton = $this->nouveauJeton();
        $this->insererJeton($db, $jeton, 'occupee@vetcare.test', date('Y-m-d H:i:s', time() + 3600));

        $app = $this->createApp();

        $app->expects($this->once())
            ->method('render')
            ->with('auth/email_verification', $this->callback(static function (array $data): bool {
                return $data['succes'] === false
                    && is_string($data['message'])
                    && str_contains($data['message'], 'déjà utilisée');
            }));

        $controller = new VerificationEmailController($app, $db);
        $controller->confirmer($jeton);

        $this->assertSame('jean.veto@vetcare.test', $db->fetchField('SELECT email FROM utilisateurs WHERE id = 1'));
        $this->assertNull($db->fetchField('SELECT email_verifie_at FROM utilisateurs WHERE id = 1'));
    }

    public function testJetonMalFormeEstRefuse(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp();

        $app->expects($this->once())
            ->method('render')
            ->with('auth/email_verification', $this->callback(static function (array $data): bool {
                return $data['succes'] === false;
            }));

        $controller = new VerificationEmailController($app, $db);
        $controller->confirmer('pas-un-jeton');
    }

    private function nouveauJeton(): string
    {
        return bin2hex(random_bytes(32));
    }

    private function insererJeton(
        SimplePdo $db,
        string $jeton,
        string $email,
        string $expireAt,
        ?string $utiliseAt = null
    ): void {
        $db->runQuery(
            'INSERT INTO jetons_verification_email (utilisateur_id, jeton_hash, email, expire_at, utilise_at, date_creation)
             VALUES (?, ?, ?, ?, ?, ?)',
            [1, hash('sha256', $jeton), $email, $expireAt, $utiliseAt, date('Y-m-d H:i:s')]
        );
    }

    /**
     * @return Engine&MockObject
     */
    private function createApp(): Engine
    {
        $request = new Request();
        $request->query = new Collection([]);
        $request->data = new Collection([]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request', 'halt', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($request);

        return $app;
    }
}
