<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\HomeController;
use App\Utils\Config;
use flight\Engine;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;
use Tests\Support\VetCareDatabase;

class HomeControllerTest extends TestCase
{
    use VetCareDatabase;

    public function testIndexRendersTheDashboardStatsAndLatestConsultations(): void
    {
        $db = $this->createVetCareDatabase();
        $this->addConsultation($db, 1, 1, '2026-12-01 09:00:00', 'Vaccination');

        // render() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'welcome',
                $this->callback(static function (array $data): bool {
                    if (!isset($data['message'], $data['env'], $data['debug'])) {
                        return false;
                    }

                    $first = $data['dernieresConsultations'][0] ?? null;

                    return $data['env'] === 'testing'
                        && $data['debug'] === true
                        && $data['stats']['proprietaires'] === 1
                        && $data['stats']['animaux'] === 1
                        && $data['stats']['consultations'] === 1
                        && is_array($data['dernieresConsultations'])
                        && count($data['dernieresConsultations']) === 1
                        && $first instanceof Collection
                        && $first->getData()['motif'] === 'Vaccination'
                        && $first->getData()['animal_nom'] === 'Milo';
                })
            );

        $config = new Config([
            'app' => [
                'env' => 'testing',
                'debug' => true,
            ],
        ]);

        $controller = new HomeController($app, $config, $db);
        $controller->index();
    }

    public function testIndexRendersEmptyDashboardWithoutDatabase(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'welcome',
                $this->callback(static function (array $data): bool {
                    return $data['stats'] === ['proprietaires' => 0, 'animaux' => 0, 'consultations' => 0]
                        && $data['dernieresConsultations'] === [];
                })
            );

        $config = new Config([
            'app' => [
                'env' => 'testing',
                'debug' => true,
            ],
        ]);

        $controller = new HomeController($app, $config);
        $controller->index();
    }
}
