<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminTableauBordController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class AdminTableauBordControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testIndexRejectsNonAdministrator(): void
    {
        $db = $this->createVetCareDatabase();
        $app = $this->createApp();

        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->stringContains('administrateur'));

        $controller = new AdminTableauBordController($app, $db, $this->mockSession('gestionnaire', 1));
        $controller->index();
    }

    public function testIndexRendersDashboardCounters(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addUtilisateur($db, 'Rabe', 'Marie', 'marie.admin@vetcare.test', 'admin');

        $maintenant = gmdate('Y-m-d H:i:s');
        $ancienne = gmdate('Y-m-d H:i:s', time() - 30 * 86400);

        $this->addAction($db, 'connexion', 'utilisateur', 2, $maintenant);
        $this->addAction($db, 'compte_creation', 'utilisateur', 2, $maintenant);
        $this->addAction($db, 'corbeille', 'animal', 1, $ancienne);

        $db->runQuery(
            'INSERT INTO medicaments (nom, quantite, seuil_alerte, prix) VALUES (?, ?, ?, ?)',
            ['Paracétamol', 2, 5, 500.0]
        );

        $this->addConsultation($db);

        $app = $this->createApp();

        $app->expects($this->once())
            ->method('render')
            ->with('admin/tableau_bord', $this->callback(static function (array $data): bool {
                return $data['totalComptes'] === 2
                    && $data['comptesParRole'] === [
                        'utilisateur' => 0,
                        'gestionnaire' => 1,
                        'administrateur' => 1,
                    ]
                    && $data['totalActions'] === 3
                    && $data['actionsRecentes'] === 2
                    && $data['connexionsRecentes'] === 1
                    && $data['stockEnAlerte'] === 1
                    && $data['fenetreJours'] === 7
                    && $data['pourcentageActionsRecentes'] === 66.7
                    && $data['repartitionRoles'] === [
                        ['code' => 'utilisateur', 'libelle' => 'Utilisateur', 'total' => 0, 'pourcentage' => 0.0],
                        ['code' => 'gestionnaire', 'libelle' => 'Gestionnaire', 'total' => 1, 'pourcentage' => 50.0],
                        ['code' => 'administrateur', 'libelle' => 'Administrateur', 'total' => 1, 'pourcentage' => 50.0],
                    ]
                    && count($data['dernieresActions']) === 3
                    && count($data['derniersComptes']) === 2
                    && $data['totalConsultations'] === 1
                    && $data['totalAnimaux'] === 1
                    && $data['consultationsParMois'] === [
                        ['libelle' => 'déc. 2026', 'total' => 1, 'pourcentage' => 100.0],
                    ]
                    && $data['animauxParEspece'] === [
                        ['libelle' => 'Chien', 'total' => 1, 'pourcentage' => 100.0],
                    ]
                    && $data['consultationsParVeterinaire'] === [
                        ['libelle' => 'Jean Rakoto', 'total' => 1, 'pourcentage' => 100.0],
                    ]
                    && $data['donutRoles'] === 'conic-gradient(#a9784f 0% 50%, #6b4226 50% 100%)';
            }));

        $controller = new AdminTableauBordController($app, $db, $this->mockSession('administrateur', 2));
        $controller->index();
    }

    public function testIndexWorksWithoutAnyJournalEntry(): void
    {
        $db = $this->createVetCareDatabase();
        $app = $this->createApp();

        $app->expects($this->once())
            ->method('render')
            ->with('admin/tableau_bord', $this->callback(static function (array $data): bool {
                return $data['totalActions'] === 0
                    && $data['actionsRecentes'] === 0
                    && $data['pourcentageActionsRecentes'] === 0.0
                    && $data['stockEnAlerte'] === 0
                    && $data['repartitionRoles'][1]['pourcentage'] === 100.0
                    && $data['donutRoles'] === 'conic-gradient(#a9784f 0% 100%)'
                    && $data['totalConsultations'] === 0
                    && $data['totalAnimaux'] === 1
                    && $data['consultationsParMois'] === []
                    && $data['consultationsParVeterinaire'] === []
                    && $data['dernieresActions'] === []
                    && count($data['derniersComptes']) === 1;
            }));

        $controller = new AdminTableauBordController($app, $db, $this->mockSession('admin', 1));
        $controller->index();
    }

    private function addUtilisateur(
        SimplePdo $db,
        string $nom,
        string $prenom,
        string $email,
        string $role
    ): int {
        $db->runQuery(
            'INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, ?)',
            [$nom, $prenom, $email, 'hash', $role]
        );

        return (int) $db->lastInsertId();
    }

    private function addAction(
        SimplePdo $db,
        string $action,
        string $entite,
        int $entiteId,
        string $date
    ): void {
        $db->runQuery(
            'INSERT INTO journal_actions (utilisateur_id, action, entite, entite_id, details, date_action)'
            . ' VALUES (?, ?, ?, ?, ?, ?)',
            [1, $action, $entite, $entiteId, 'Test', $date]
        );
    }

    /**
     * @param array<string, mixed> $query
     * @return Engine&MockObject
     */
    private function createApp(array $query = []): Engine
    {
        $request = new Request();
        $request->query = new Collection($query);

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
    private function mockSession(string $role, int $id): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();

        $session->method('get')->willReturnCallback(
            static function (string $key) use ($role, $id) {
                if ($key === 'utilisateur') {
                    return ['id' => $id, 'nom' => 'Test', 'prenom' => 'Admin', 'role' => $role];
                }

                return null;
            }
        );
        $session->method('set')->willReturnSelf();
        $session->method('delete')->willReturnSelf();

        return $session;
    }
}
