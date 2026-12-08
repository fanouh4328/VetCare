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
            ->with('/consultations');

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
     * @param array<string, mixed> $data
     */
    private function requestWith(array $data): Request
    {
        $request = new Request();
        $request->data = new Collection($data);

        return $request;
    }
}
