<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ClientController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class ClientControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testAccueilShowsTheClientAnimalsAndNextAppointments(): void
    {
        $db = $this->createVetCareDatabase();
        $clientId = $this->addClientAccount($db);
        $demain = date('Y-m-d', time() + 86400);

        $this->addConsultation($db, 1, $clientId, $demain . ' 10:00:00', 'Contrôle', 'en_attente');

        $app = $this->createApp();
        $app->expects($this->once())
            ->method('render')
            ->with('client/accueil', $this->callback(static function (array $data): bool {
                return is_array($data['client'])
                    && $data['client']['nom'] === 'Rakoto'
                    && count($data['animaux']) === 1
                    && count($data['rendezVous']) === 1
                    && is_string($data['csrfToken'])
                    && $data['csrfToken'] !== '';
            }));

        $controller = new ClientController($app, $db, $this->mockSession($clientId, 'client', 'jeton'));
        $controller->index();
    }

    public function testAnimalStoreAddsAnAnimalForTheConnectedClient(): void
    {
        $db = $this->createVetCareDatabase();
        $clientId = $this->addClientAccount($db);

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'nom' => 'Rex',
            'espece' => 'Chien',
            'race' => 'Labrador',
            'sexe' => 'Mâle',
            'date_naissance' => '2024-01-10',
        ]);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/client/accueil');

        $controller = new ClientController($app, $db, $this->mockSession($clientId, 'client', 'jeton'));
        $controller->animalStore();

        $ligne = $db->fetchRow("SELECT proprietaire_id, nom, espece FROM animaux WHERE nom = 'Rex'");

        $this->assertNotNull($ligne);
        $this->assertSame(1, (int) $ligne['proprietaire_id']);
        $this->assertSame('Chien', $ligne['espece']);
    }

    public function testClientStoreAddsAClient(): void
    {
        $db = $this->createVetCareDatabase();
        $clientId = $this->addClientAccount($db);

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'nom' => 'Randria',
            'prenom' => 'Michel',
            'telephone' => '0340000002',
            'email' => 'michel@test.com',
            'adresse' => 'Antananarivo',
        ]);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/client/accueil');

        $controller = new ClientController($app, $db, $this->mockSession($clientId, 'client', 'jeton'));
        $controller->clientStore();

        $ligne = $db->fetchRow("SELECT prenom, email FROM proprietaires WHERE nom = 'Randria'");

        $this->assertNotNull($ligne);
        $this->assertSame('Michel', $ligne['prenom']);
        $this->assertSame('michel@test.com', $ligne['email']);
    }

    public function testRdvStoreAddsAnAppointmentWithTheChosenDate(): void
    {
        $db = $this->createVetCareDatabase();
        $clientId = $this->addClientAccount($db);
        $demain = date('Y-m-d', time() + 86400);

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'animal_id' => '1',
            'date' => $demain,
            'heure' => '10:30',
            'motif' => 'Vaccination',
        ]);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/client/rendez-vous');

        $controller = new ClientController($app, $db, $this->mockSession($clientId, 'client', 'jeton'));
        $controller->rdvStore();

        $ligne = $db->fetchRow('SELECT date_consultation, motif, statut FROM consultations WHERE animal_id = 1');

        $this->assertNotNull($ligne);
        $this->assertSame($demain . ' 10:30:00', $ligne['date_consultation']);
        $this->assertSame('Vaccination', $ligne['motif']);
        $this->assertSame('en_attente', $ligne['statut']);
    }

    public function testRdvStoreRefusesATakenSlot(): void
    {
        $db = $this->createVetCareDatabase();
        $clientId = $this->addClientAccount($db);
        $demain = date('Y-m-d', time() + 86400);

        $this->addConsultation($db, 1, 1, $demain . ' 10:30:00', 'Déjà pris', 'confirme');

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'animal_id' => '1',
            'date' => $demain,
            'heure' => '10:30',
            'motif' => 'Vaccination',
        ]);
        $app->expects($this->never())->method('redirect');
        $app->expects($this->once())
            ->method('render')
            ->with('client/rendez_vous', $this->callback(static function (array $data): bool {
                return isset($data['errors']['heure']);
            }));

        $controller = new ClientController($app, $db, $this->mockSession($clientId, 'client', 'jeton'));
        $controller->rdvStore();

        $total = (int) $db->fetchField('SELECT COUNT(*) FROM consultations');
        $this->assertSame(1, $total);
    }

    public function testRdvStoreRefusesTheAnimalOfAnotherClient(): void
    {
        $db = $this->createVetCareDatabase();
        $clientId = $this->addClientAccount($db);

        $db->runQuery(
            "INSERT INTO proprietaires (nom, prenom, email) VALUES ('Autre', 'Client', 'autre@test.com')"
        );
        $autreId = (int) $db->lastInsertId();
        $animalAutre = $this->addAnimal($db, $autreId, 'Coco', 'Oiseau');

        $app = $this->createApp([
            'csrf_token' => 'jeton',
            'animal_id' => (string) $animalAutre,
            'date' => date('Y-m-d', time() + 86400),
            'heure' => '11:00',
            'motif' => 'Contrôle',
        ]);
        $app->expects($this->never())->method('redirect');
        $app->expects($this->once())
            ->method('render')
            ->with('client/rendez_vous', $this->callback(static function (array $data): bool {
                return isset($data['errors']['animal_id']);
            }));

        $controller = new ClientController($app, $db, $this->mockSession($clientId, 'client', 'jeton'));
        $controller->rdvStore();

        $total = (int) $db->fetchField('SELECT COUNT(*) FROM consultations');
        $this->assertSame(0, $total);
    }

    public function testAccueilRedirectsToTheClientFormWithoutClientRecord(): void
    {
        $db = $this->createVetCareDatabase();
        $clientId = $this->addClientAccount($db, 'inconnu@test.com');

        $app = $this->createApp();
        $app->expects($this->once())
            ->method('render')
            ->with('client/accueil', $this->callback(static function (array $data): bool {
                return $data['client'] === null && $data['animaux'] === [];
            }));

        $controller = new ClientController($app, $db, $this->mockSession($clientId, 'client', 'jeton'));
        $controller->index();
    }

    private function addClientAccount(SimplePdo $db, string $email = 'paul@test.com'): int
    {
        $db->runQuery(
            "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES ('Rakoto', 'Paul', ?, 'hash', 'client')",
            [$email]
        );

        return (int) $db->lastInsertId();
    }

    /**
     * @param array<string, string> $data
     * @return Engine&MockObject
     */
    private function createApp(array $data = []): Engine
    {
        $request = new Request();
        $request->query = new Collection();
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
    private function mockSession(int $utilisateurId, string $role, ?string $csrfToken): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) use ($utilisateurId, $role, $csrfToken) {
                if ($key === 'utilisateur') {
                    return ['id' => $utilisateurId, 'nom' => 'Paul', 'prenom' => 'Rakoto', 'role' => $role];
                }

                if ($key === 'csrf_token') {
                    return $csrfToken;
                }

                return null;
            }
        );
        $session->method('set')->willReturnSelf();
        $session->method('delete')->willReturnSelf();

        return $session;
    }
}
