<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\VeterinaireController;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class VeterinaireControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testIndexRendersTheCountsAndTheNextAppointments(): void
    {
        $db = $this->createVetCareDatabase();
        $aujourdhui = date('Y-m-d');
        $apresDemain = date('Y-m-d', time() + 2 * 86400);
        $hier = date('Y-m-d', time() - 86400);

        $this->addConsultation($db, 1, 1, $aujourdhui . ' 00:01:00', 'Suivi', 'en_cours');
        $this->addConsultation($db, 1, 1, $aujourdhui . ' 00:02:00', 'Vaccination', 'confirme');
        $this->addConsultation($db, 1, 1, $apresDemain . ' 10:00:00', 'Contrôle', 'en_attente');
        $this->addConsultation($db, 1, 1, $apresDemain . ' 11:00:00', 'Urgence', 'termine');
        $this->addConsultation($db, 1, 1, $hier . ' 09:00:00', 'Ancien', 'termine');

        $db->runQuery(
            'UPDATE consultations SET remarque = ?, rappel_date = ? WHERE motif = ?',
            ['Revenir dans 1 mois', date('Y-m-d', time() + 30 * 86400), 'Contrôle']
        );

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with('veterinaire/tableau_bord', $this->callback(static function (array $data): bool {
                $prochains = $data['prochains'] ?? [];

                if (!is_array($prochains) || count($prochains) !== 1 || !($prochains[0] instanceof Collection)) {
                    return false;
                }

                $prochain = $prochains[0]->getData();

                $rappels = $data['rappels'] ?? [];

                if (!is_array($rappels) || count($rappels) !== 1 || !($rappels[0] instanceof Collection)) {
                    return false;
                }

                $rappel = $rappels[0]->getData();

                return $data['rdvAujourdhui'] === 2
                    && $data['enAttente'] === 1
                    && $data['confirmes'] === 1
                    && $data['enCours'] === 1
                    && $data['terminees'] === 2
                    && $prochain['motif'] === 'Contrôle'
                    && $prochain['animal_nom'] === 'Milo'
                    && $rappel['remarque'] === 'Revenir dans 1 mois'
                    && $rappel['animal_nom'] === 'Milo'
                    && is_array($data['statuts'])
                    && array_key_exists('absent', $data['statuts']);
            }));

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();
        $session->method('get')->willReturn(null);
        $session->method('delete')->willReturnSelf();

        $controller = new VeterinaireController($app, $db, $session);
        $controller->index();
    }

    public function testPlanningGroupsTheAppointmentsByDay(): void
    {
        $db = $this->createVetCareDatabase();
        $jour1 = date('Y-m-d', time() + 3 * 86400);
        $jour2 = date('Y-m-d', time() + 4 * 86400);

        $this->addConsultation($db, 1, 1, $jour1 . ' 09:00:00', 'Vaccination', 'confirme');
        $this->addConsultation($db, 1, 1, $jour1 . ' 14:00:00', 'Contrôle', 'en_attente');
        $this->addConsultation($db, 1, 1, $jour2 . ' 10:00:00', 'Urgence', 'en_attente');

        $request = new Request();
        $request->query = new Collection(['debut' => $jour1]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt', 'request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('render')
            ->with('veterinaire/planning', $this->callback(static function (array $data) use ($jour1, $jour2): bool {
                $groupes = $data['groupes'] ?? [];

                return $data['debut'] === $jour1
                    && is_array($groupes)
                    && count($groupes[$jour1] ?? []) === 2
                    && count($groupes[$jour2] ?? []) === 1
                    && $data['debutSuivant'] !== $jour1;
            }));

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();
        $session->method('get')->willReturn(null);
        $session->method('delete')->willReturnSelf();

        $controller = new VeterinaireController($app, $db, $session);
        $controller->planning();
    }
}
