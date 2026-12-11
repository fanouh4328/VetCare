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

        $app->method('request')->willReturn($this->requestWithQuery(['q' => '']));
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
            'animal_id' => '1',
            'date_consultation' => '2026-12-08T09:30',
            'motif' => 'Vaccination',
            'diagnostic' => 'Bonne santé',
            'traitement' => 'Vaccin',
            'notes' => '',
        ]));
        $app->expects($this->once())
            ->method('redirect')
            ->with('/consultations/1');

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->store();

        $row = $db->fetchRow('SELECT animal_id, utilisateur_id, date_consultation, motif, diagnostic, notes FROM consultations');
        $this->assertInstanceOf(Collection::class, $row);

        $consultation = $row->getData();
        $this->assertSame(1, (int) $consultation['animal_id']);
        $this->assertSame(1, (int) $consultation['utilisateur_id']);
        $this->assertSame('2026-12-08 09:30:00', $consultation['date_consultation']);
        $this->assertSame('Vaccination', $consultation['motif']);
        $this->assertSame('Bonne santé', $consultation['diagnostic']);
        $this->assertNull($consultation['notes']);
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
            'animal_id' => '1',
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
            'animal_id' => '999',
            'date_consultation' => '2026-12-08T09:30',
            'motif' => 'Contrôle',
        ]));
        $app->expects($this->once())
            ->method('render')
            ->with('consultations/create', $this->callback(static function (array $data): bool {
                return isset($data['errors']['animal_id']);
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
            'animal_id' => '1',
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

        $app->method('request')->willReturn($this->requestWithQuery(['q' => '']));
        $app->expects($this->once())
            ->method('render')
            ->with('consultations/index', $this->callback(static function (array $data): bool {
                return is_string($data['csrfToken']) && $data['csrfToken'] !== '';
            }));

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

    public function testIndexFiltersConsultationsWithTheSearchTerm(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination');
        $this->addConsultation($db, 1, 1, '2026-12-02 10:00:00', 'Boiterie');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWithQuery(['q' => 'boit']));
        $app->expects($this->once())
            ->method('render')
            ->with('consultations/index', $this->callback(static function (array $data): bool {
                return count($data['consultations']) === 1
                    && $data['consultations'][0]->getData()['motif'] === 'Boiterie'
                    && $data['total'] === 1;
            }));

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->index();
    }

    public function testIndexSortsConsultationsFromOldestToNewest(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-05 09:00:00', 'Recente');
        $this->addConsultation($db, 1, 1, '2026-11-01 09:00:00', 'Ancienne');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWithQuery(['tri' => 'ancien']));
        $app->expects($this->once())
            ->method('render')
            ->with('consultations/index', $this->callback(static function (array $data): bool {
                return $data['consultations'][0]->getData()['motif'] === 'Ancienne'
                    && $data['tri'] === 'ancien';
            }));

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->index();
    }

    public function testIndexFiltersConsultationsByPeriod(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-11-15 09:00:00', 'Hors periode');
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Dans periode');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWithQuery(['du' => '2026-12-01']));
        $app->expects($this->once())
            ->method('render')
            ->with('consultations/index', $this->callback(static function (array $data): bool {
                return count($data['consultations']) === 1
                    && $data['consultations'][0]->getData()['motif'] === 'Dans periode';
            }));

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->index();
    }

    public function testIndexIgnoresAnInvalidPeriod(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWithQuery(['du' => '2026-13-45']));
        $app->expects($this->once())
            ->method('render')
            ->with('consultations/index', $this->callback(static function (array $data): bool {
                return count($data['consultations']) === 1 && $data['du'] === '';
            }));

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->index();
    }

    public function testIndexPaginatesConsultations(): void
    {
        $db = $this->createVetCareDatabase();

        for ($i = 1; $i <= 11; $i++) {
            $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Motif ' . $i);
        }

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->method('request')->willReturn($this->requestWithQuery(['page' => '2']));
        $app->expects($this->once())
            ->method('render')
            ->with('consultations/index', $this->callback(static function (array $data): bool {
                return count($data['consultations']) === 1
                    && $data['total'] === 11
                    && $data['totalPages'] === 2
                    && $data['page'] === 2;
            }));

        $controller = new ConsultationController($app, $db, $this->mockSession('token', 1));
        $controller->index();
    }

    private function mockSession(string $csrfToken, ?int $utilisateurId = null): Session
    {
        $utilisateur = $utilisateurId === null ? null : ['id' => $utilisateurId];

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

    /**
     * @param array<string, mixed> $query
     */
    private function requestWithQuery(array $query): Request
    {
        $request = new Request();
        $request->query = new Collection($query);

        return $request;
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
