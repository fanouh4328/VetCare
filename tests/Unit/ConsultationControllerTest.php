<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ConsultationController;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class ConsultationControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testIndexRendersTheConsultationsWithRelations(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/index', $this->callback(static function (array $data): bool {
                if (!isset($data['consultations']) || !is_array($data['consultations'])) {
                    return false;
                }

                $first = $data['consultations'][0] ?? null;

                if (!($first instanceof Collection)) {
                    return false;
                }

                $consultation = $first->getData();

                return count($data['consultations']) === 1
                    && $consultation['motif'] === 'Vaccination'
                    && $consultation['animal_nom'] === 'Milo'
                    && $consultation['proprietaire_nom'] === 'Rakoto'
                    && $consultation['utilisateur_nom'] === 'Rakoto';
            }));

        $request = new Request();
        $request->query = new Collection([]);
        $app->method('request')->willReturn($request);

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->index();
    }

    public function testCreateRendersTheFormWithAvailableAnimals(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/create', $this->callback(static function (array $data): bool {
                if (!isset($data['animaux']) || !is_array($data['animaux']) || $data['animaux'] === []) {
                    return false;
                }

                $animal = $data['animaux'][0];

                if (!($animal instanceof Collection)) {
                    return false;
                }

                $row = $animal->getData();

                return $row['nom'] === 'Milo'
                    && $data['values']['animal_nom'] === ''
                    && $data['errors'] === []
                    && is_string($data['csrfToken']);
            }));

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->create();
    }

    public function testStoreCreatesTheConsultationForTheLoggedInUser(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'animal_nom' => 'Milo',
            'date_consultation' => '2026-12-08T09:30',
            'motif' => 'Vaccination',
            'symptomes' => 'Fièvre et toux',
            'diagnostic' => 'Bonne santé',
            'traitement' => 'Vaccin',
            'notes' => '',
            'remarque' => 'Revenir dans 1 mois',
            'rappel_date' => '2027-01-08',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/consultations/1');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->store();

        $row = $db->fetchRow(
            'SELECT animal_id, utilisateur_id, date_consultation, motif, symptomes, diagnostic,'
            . ' notes, remarque, rappel_date FROM consultations'
        );
        $this->assertInstanceOf(Collection::class, $row);

        $consultation = $row->getData();
        $this->assertSame(1, (int) $consultation['animal_id']);
        $this->assertSame(1, (int) $consultation['utilisateur_id']);
        $this->assertSame('2026-12-08 09:30:00', $consultation['date_consultation']);
        $this->assertSame('Vaccination', $consultation['motif']);
        $this->assertSame('Fièvre et toux', $consultation['symptomes']);
        $this->assertSame('Bonne santé', $consultation['diagnostic']);
        $this->assertNull($consultation['notes']);
        $this->assertSame('Revenir dans 1 mois', $consultation['remarque']);
        $this->assertSame('2027-01-08', $consultation['rappel_date']);
    }

    public function testStoreRejectsAnInvalidRappelDate(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'animal_id' => '1',
            'date_consultation' => '2026-12-08T09:30',
            'motif' => 'Vaccination',
            'rappel_date' => '2026-13-40',
        ]));
        $app->expects($this->once())
            ->method('render')
            ->with('consultations/create', $this->callback(static function (array $data): bool {
                return isset($data['errors']['rappel_date']);
            }));
        $app->expects($this->never())->method('redirect');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->store();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM consultations');
        $this->assertSame(0, $count);
    }

    public function testStoreRejectsAMissingMotif(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'animal_nom' => 'Milo',
            'date_consultation' => '2026-12-08T09:30',
            'motif' => '',
        ]));
        $app->expects($this->once())
            ->method('render')
            ->with('consultations/create', $this->callback(static function (array $data): bool {
                return isset($data['errors']['motif']);
            }));
        $app->expects($this->never())->method('redirect');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->store();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM consultations');
        $this->assertSame(0, $count);
    }

    public function testStoreRejectsAnUnknownAnimal(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'animal_nom' => 'Inconnu',
            'date_consultation' => '2026-12-08T09:30',
            'motif' => 'Contrôle',
        ]));
        $app->expects($this->once())
            ->method('render')
            ->with('consultations/create', $this->callback(static function (array $data): bool {
                return isset($data['errors']['animal_nom']);
            }));
        $app->expects($this->never())->method('redirect');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->store();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM consultations');
        $this->assertSame(0, $count);
    }

    public function testStoreRejectsAnInvalidCsrfToken(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'mauvais-token',
            'animal_nom' => 'Milo',
            'date_consultation' => '2026-12-08T09:30',
            'motif' => 'Vaccination',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->store();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM consultations');
        $this->assertSame(0, $count);
    }

    public function testIndexPassesACsrfTokenForTheRowActions(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/index', $this->callback(static function (array $data): bool {
                return is_string($data['csrfToken']) && $data['csrfToken'] !== '';
            }));

        $request = new Request();
        $request->query = new Collection([]);
        $app->method('request')->willReturn($request);

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->index();
    }

    public function testShowRendersTheConsultationWithItsRelations(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/show', $this->callback(static function (array $data): bool {
                if (!($data['consultation'] instanceof Collection)) {
                    return false;
                }

                $consultation = $data['consultation']->getData();

                return $consultation['motif'] === 'Vaccination'
                    && $consultation['animal_nom'] === 'Milo'
                    && $consultation['animal_espece'] === 'Chien'
                    && $consultation['proprietaire_nom'] === 'Rakoto'
                    && $consultation['proprietaire_prenom'] === 'Paul'
                    && $consultation['utilisateur_prenom'] === 'Jean'
                    && is_string($data['csrfToken']);
            }));

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->show('1');
    }

    public function testShowHaltsWith404WhenTheConsultationDoesNotExist(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->never())->method('render');
        $app->expects($this->once())
            ->method('halt')
            ->with(404, $this->anything());

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->show('999');
    }

    public function testEditRendersThePrefilledForm(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/edit', $this->callback(static function (array $data): bool {
                return $data['consultationId'] === 1
                    && $data['values']['animal_id'] === '1'
                    && $data['values']['date_consultation'] === '2026-12-01T09:00'
                    && $data['values']['motif'] === 'Vaccination'
                    && $data['errors'] === []
                    && is_array($data['animaux']);
            }));

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->edit('1');
    }

    public function testEditHaltsWith404WhenTheConsultationDoesNotExist(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->never())->method('render');
        $app->expects($this->once())
            ->method('halt')
            ->with(404, $this->anything());

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->edit('999');
    }

    public function testUpdateSavesTheConsultation(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'animal_id' => '1',
            'date_consultation' => '2026-12-02T10:15',
            'motif' => 'Contrôle',
            'diagnostic' => 'RAS',
            'traitement' => '',
            'notes' => '',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/consultations/1');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->update('1');

        $row = $db->fetchRow('SELECT motif, date_consultation, diagnostic, traitement FROM consultations WHERE id = 1');
        $this->assertInstanceOf(Collection::class, $row);

        $consultation = $row->getData();
        $this->assertSame('Contrôle', $consultation['motif']);
        $this->assertSame('2026-12-02 10:15:00', $consultation['date_consultation']);
        $this->assertSame('RAS', $consultation['diagnostic']);
        $this->assertNull($consultation['traitement']);
    }

    public function testUpdateRendersErrorsWhenTheMotifIsEmpty(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'animal_id' => '1',
            'date_consultation' => '2026-12-02T10:15',
            'motif' => '   ',
        ]));
        $app->expects($this->once())
            ->method('render')
            ->with('consultations/edit', $this->callback(static function (array $data): bool {
                return isset($data['errors']['motif']) && $data['consultationId'] === 1;
            }));
        $app->expects($this->never())->method('redirect');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->update('1');

        $motif = (string) $db->fetchField('SELECT motif FROM consultations WHERE id = 1');
        $this->assertSame('Vaccination', $motif);
    }

    public function testUpdateRejectsAnInvalidCsrfToken(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'mauvais-token',
            'animal_id' => '1',
            'date_consultation' => '2026-12-02T10:15',
            'motif' => 'Pirate',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->update('1');

        $motif = (string) $db->fetchField('SELECT motif FROM consultations WHERE id = 1');
        $this->assertSame('Vaccination', $motif);
    }

    public function testDestroyDeletesTheConsultation(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/consultations');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->destroy('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM consultations');
        $this->assertSame(0, $count);
    }

    public function testDestroyRejectsAnInvalidCsrfToken(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'mauvais-token']));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->destroy('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM consultations');
        $this->assertSame(1, $count);
    }

    public function testDestroyHaltsWith404WhenTheConsultationDoesNotExist(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('halt')
            ->with(404, $this->anything());

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->destroy('999');
    }

    public function testStoreRefusesTheSecretary(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'animal_id' => '1',
            'date_consultation' => '2026-12-08T09:30',
            'motif' => 'Vaccination',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1, 'secretaire'));
        $controller->store();

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM consultations');
        $this->assertSame(0, $count);
    }

    public function testDestroyRefusesTheSecretary(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1, 'secretaire'));
        $controller->destroy('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM consultations');
        $this->assertSame(1, $count);
    }

    private function mockSession(
        string $csrfToken,
        ?int $utilisateurId = null,
        string $role = 'veterinaire'
    ): Session {
        $utilisateur = $utilisateurId === null ? null : ['id' => $utilisateurId, 'role' => $role];

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) use ($csrfToken, $utilisateur) {
                if ($key === 'csrf_token') {
                    return $csrfToken;
                }

                if ($key === 'utilisateur') {
                    return $utilisateur;
                }

                return null;
            }
        );
        $session->method('set')->willReturnSelf();

        return $session;
    }

    public function testChangerStatutLetsTheVeterinarianMarkAnAppointmentAsTermine(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination', 'en_cours');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'statut' => 'termine',
            'source' => 'suivi',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/consultations/suivi-rendez-vous');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1, 'veterinaire'));
        $controller->changerStatut('1');

        $statut = (string) $db->fetchField('SELECT statut FROM consultations WHERE id = 1');
        $this->assertSame('termine', $statut);
    }

    public function testChangerStatutReturnsToTheRecordWhenSourceIsFiche(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination', 'en_attente');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'statut' => 'en_cours',
            'source' => 'fiche',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/consultations/1');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1, 'veterinaire'));
        $controller->changerStatut('1');

        $statut = (string) $db->fetchField('SELECT statut FROM consultations WHERE id = 1');
        $this->assertSame('en_cours', $statut);
    }

    public function testChangerStatutRefusesTheSecretaryOnAMedicalStatut(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination', 'en_attente');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'statut' => 'termine',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1, 'secretaire'));
        $controller->changerStatut('1');

        $statut = (string) $db->fetchField('SELECT statut FROM consultations WHERE id = 1');
        $this->assertSame('en_attente', $statut);
    }

    public function testChangerStatutRefusesTheSecretary(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination', 'en_attente');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'statut' => 'confirme',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1, 'secretaire'));
        $controller->changerStatut('1');

        $statut = (string) $db->fetchField('SELECT statut FROM consultations WHERE id = 1');
        $this->assertSame('en_attente', $statut);
    }

    public function testChangerStatutRejectsAnUnknownStatut(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'statut' => 'invente',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(400, $this->anything());

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->changerStatut('1');

        $statut = (string) $db->fetchField('SELECT statut FROM consultations WHERE id = 1');
        $this->assertSame('en_attente', $statut);
    }

    public function testChangerStatutRejectsAnInvalidCsrfToken(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'mauvais-token',
            'statut' => 'termine',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->changerStatut('1');

        $statut = (string) $db->fetchField('SELECT statut FROM consultations WHERE id = 1');
        $this->assertSame('en_attente', $statut);
    }

    public function testChangerStatutHaltsWith404WhenTheConsultationDoesNotExist(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'statut' => 'termine',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(404, $this->anything());

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->changerStatut('999');
    }

    public function testSuiviRendezVousFiltersByStatutAndPassesEditableStatuses(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination', 'en_attente');
        $this->addConsultation($db, 1, 1, '2026-12-02 10:00:00', 'Contrôle', 'confirme');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/suivi_rendez_vous', $this->callback(static function (array $data): bool {
                if (!isset($data['rendezVous'][0]) || !($data['rendezVous'][0] instanceof Collection)) {
                    return false;
                }

                $ligne = $data['rendezVous'][0]->getData();
                $modifiables = $data['statutsModifiables'] ?? [];

                return count($data['rendezVous']) === 1
                    && $ligne['motif'] === 'Contrôle'
                    && $ligne['statut'] === 'confirme'
                    && $data['statut'] === 'confirme'
                    && is_array($modifiables)
                    && array_key_exists('termine', $modifiables);
            }));

        $app->method('request')->willReturn($this->requestWith([], ['statut' => 'confirme']));

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1, 'veterinaire'));
        $controller->suiviRendezVous();
    }

    public function testAjouterPrescriptionCreatesALineForTheVeterinarian(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);
        $this->addMedicament($db, 'Amoxicilline', 12);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'medicament_id' => '1',
            'dosage' => '1 comprimé',
            'frequence' => '2 fois par jour',
            'duree' => '5 jours',
            'quantite' => '10',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/consultations/1');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1, 'veterinaire'));
        $controller->ajouterPrescription('1');

        $row = $db->fetchRow('SELECT consultation_id, medicament_id, medicament_nom, dosage, frequence, duree, quantite, valide FROM prescriptions');
        $this->assertInstanceOf(Collection::class, $row);

        $ligne = $row->getData();
        $this->assertSame(1, (int) $ligne['consultation_id']);
        $this->assertSame(1, (int) $ligne['medicament_id']);
        $this->assertSame('Amoxicilline', $ligne['medicament_nom']);
        $this->assertSame('1 comprimé', $ligne['dosage']);
        $this->assertSame('2 fois par jour', $ligne['frequence']);
        $this->assertSame('5 jours', $ligne['duree']);
        $this->assertSame(10, (int) $ligne['quantite']);
        $this->assertSame(0, (int) $ligne['valide']);
    }

    public function testAjouterPrescriptionAcceptsAFreeMedicineName(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'medicament_id' => '',
            'medicament_nom_libre' => 'Ivermectine',
            'dosage' => '1 ml',
            'frequence' => '1 fois',
            'duree' => '3 jours',
            'quantite' => '2',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/consultations/1');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1, 'veterinaire'));
        $controller->ajouterPrescription('1');

        $row = $db->fetchRow('SELECT medicament_id, medicament_nom, quantite FROM prescriptions');
        $this->assertInstanceOf(Collection::class, $row);
        $ligne = $row->getData();
        $this->assertNull($ligne['medicament_id']);
        $this->assertSame('Ivermectine', $ligne['medicament_nom']);
        $this->assertSame(2, (int) $ligne['quantite']);
    }

    public function testAjouterPrescriptionRefusesTheSecretary(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);
        $this->addMedicament($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith([
            'csrf_token' => 'token',
            'medicament_id' => '1',
            'dosage' => '1 comprimé',
            'frequence' => '2 fois par jour',
            'duree' => '5 jours',
            'quantite' => '10',
        ]));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1, 'secretaire'));
        $controller->ajouterPrescription('1');

        $count = (int) $db->fetchField('SELECT COUNT(*) FROM prescriptions');
        $this->assertSame(0, $count);
    }

    public function testValiderPrescriptionMarksTheLinesAsValidated(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);
        $db->runQuery(
            'INSERT INTO prescriptions (consultation_id, medicament_nom, dosage, frequence, duree, quantite)'
            . " VALUES (1, 'Amoxicilline', '1 comprimé', '2 fois par jour', '5 jours', 10)"
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/consultations/1');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1, 'veterinaire'));
        $controller->validerPrescription('1');

        $valide = (int) $db->fetchField('SELECT valide FROM prescriptions WHERE consultation_id = 1');
        $this->assertSame(1, $valide);
    }

    public function testValiderPrescriptionRefusesTheSecretary(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);
        $db->runQuery(
            'INSERT INTO prescriptions (consultation_id, medicament_nom, dosage, frequence, duree, quantite)'
            . " VALUES (1, 'Amoxicilline', '1 comprimé', '2 fois par jour', '5 jours', 10)"
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWith(['csrf_token' => 'token']));
        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1, 'secretaire'));
        $controller->validerPrescription('1');

        $valide = (int) $db->fetchField('SELECT valide FROM prescriptions WHERE consultation_id = 1');
        $this->assertSame(0, $valide);
    }

    public function testShowPassesPrescriptionsAndMedicaments(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);
        $this->addMedicament($db);
        $db->runQuery(
            'INSERT INTO prescriptions (consultation_id, medicament_nom, dosage, frequence, duree, quantite)'
            . " VALUES (1, 'Paracétamol', '1 comprimé', '2 fois par jour', '3 jours', 6)"
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/show', $this->callback(static function (array $data): bool {
                if (!isset($data['prescriptions'][0]) || !($data['prescriptions'][0] instanceof Collection)) {
                    return false;
                }

                return $data['prescriptions'][0]->getData()['medicament_nom'] === 'Paracétamol'
                    && $data['prescriptionAValider'] === true
                    && $data['peutPrescrire'] === true
                    && count($data['medicaments']) === 1;
            }));

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1, 'veterinaire'));
        $controller->show('1');
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $query
     */
    private function requestWith(array $data, array $query = []): Request
    {
        $request = new Request();
        $request->data = new Collection($data);
        $request->query = new Collection($query);

        return $request;
    }
}
