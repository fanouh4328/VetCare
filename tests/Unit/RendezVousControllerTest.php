<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\RendezVousController;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class RendezVousControllerTest extends TestCase
{
    use VetCareDatabase;

    /** Jour de test : une semaine plus tard, donc toujours dans le futur. */
    private string $jour = '';

    protected function setUp(): void
    {
        $this->jour = gmdate('Y-m-d', time() + 7 * 86400);
    }

    public function testIndexMarksTheHoursAlreadyTaken(): void
    {
        $db = $this->createVetCareDatabase();
        $jour = $this->jour;
        $this->addConsultation($db, 1, 1, $jour . ' 09:30:00');

        $app = $this->createApp(['date' => $jour]);

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/rendez_vous', $this->callback(static function (array $data) use ($jour): bool {
                return $data['date'] === $jour
                    && count($data['creneaux']) === 18
                    && $data['creneauxLibres'] === 17
                    && $data['creneaux'][0] === ['heure' => '08:00', 'libre' => true]
                    && $data['creneaux'][3] === ['heure' => '09:30', 'libre' => false]
                    && $data['creneaux'][17] === ['heure' => '16:30', 'libre' => true];
            }));

        $controller = new RendezVousController($app, $db, $this->mockSession(null));
        $controller->index();
    }

    public function testReserverCreatesAConsultationAtTheChosenHour(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp([], [
            'csrf_token' => 'jeton',
            'date' => $this->jour,
            'heure' => '10:00',
            'animal_id' => '1',
            'motif' => '',
        ]);

        $app->expects($this->once())
            ->method('redirect')
            ->with('/consultations/1');

        $controller = new RendezVousController($app, $db, $this->mockSession('jeton'));
        $controller->reserver();

        $ligne = $db->fetchRow('SELECT * FROM consultations WHERE id = ?', [1]);
        $this->assertNotNull($ligne);

        $donnees = $ligne->getData();
        $this->assertSame($this->jour . ' 10:00:00', $donnees['date_consultation']);
        $this->assertSame('Rendez-vous', $donnees['motif']);
        $this->assertSame(1, (int) $donnees['animal_id']);
        $this->assertSame(1, (int) $donnees['utilisateur_id']);
        $this->assertSame('en_attente', $donnees['statut']);
    }

    public function testIndexFreesTheHourOfACancelledAppointment(): void
    {
        $db = $this->createVetCareDatabase();
        $jour = $this->jour;
        $this->addConsultation($db, 1, 1, $jour . ' 09:30:00', 'Rendez-vous', 'annule');

        $app = $this->createApp(['date' => $jour]);

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/rendez_vous', $this->callback(static function (array $data): bool {
                return $data['creneauxLibres'] === 18
                    && $data['creneaux'][3] === ['heure' => '09:30', 'libre' => true];
            }));

        $controller = new RendezVousController($app, $db, $this->mockSession(null));
        $controller->index();
    }

    public function testReserverRefusesAnHourAlreadyTaken(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, $this->jour . ' 10:00:00');

        $app = $this->createApp([], [
            'csrf_token' => 'jeton',
            'date' => $this->jour,
            'heure' => '10:00',
            'animal_id' => '1',
            'motif' => 'Rendez-vous',
        ]);

        $app->expects($this->once())
            ->method('render')
            ->with('consultations/rendez_vous', $this->callback(static function (array $data): bool {
                return $data['errors']['heure'] === 'Cet horaire est déjà pris ou déjà passé. Choisissez-en un autre.';
            }));

        $controller = new RendezVousController($app, $db, $this->mockSession('jeton'));
        $controller->reserver();

        $this->assertSame(1, (int) $db->fetchField('SELECT COUNT(*) FROM consultations'));
    }

    public function testReserverRefusesAnInvalidCsrfToken(): void
    {
        $db = $this->createVetCareDatabase();

        $app = $this->createApp([], [
            'csrf_token' => 'faux',
            'date' => $this->jour,
            'heure' => '10:00',
            'animal_id' => '1',
        ]);

        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->stringContains('Requête invalide'));

        $controller = new RendezVousController($app, $db, $this->mockSession('jeton'));
        $controller->reserver();

        $this->assertSame(0, (int) $db->fetchField('SELECT COUNT(*) FROM consultations'));
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $data
     * @return Engine&MockObject
     */
    private function createApp(array $query = [], array $data = []): Engine
    {
        $request = new Request();
        $request->query = new Collection($query);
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
    private function mockSession(?string $csrfToken): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) use ($csrfToken) {
                if ($key === 'utilisateur') {
                    return ['id' => 1, 'nom' => 'Rakoto', 'prenom' => 'Jean', 'role' => 'veterinaire'];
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
