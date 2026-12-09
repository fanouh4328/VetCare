<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AnimalController;
use App\Controller\AuthController;
use App\Controller\ConsultationController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Controller\ProfilController;
use App\Controller\ProprietaireController;
use App\Middleware\AuthMiddleware;
use App\Middleware\GestionnaireMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {

    if (DatabaseFactory::isEnabled($config)) {

        // Routes publiques
        $router->get('/login', [AuthController::class, 'index']);
        $router->post('/login', [AuthController::class, 'login']);
        $router->post('/logout', [AuthController::class, 'logout']);

        // Routes accessibles à tout utilisateur connecté
        $router->group('', function (Router $router) {

            $router->get('/', [HomeController::class, 'index']);

            // Profil de l'utilisateur connecté
            $router->get('/profil', [ProfilController::class, 'index']);
            $router->post('/profil', [ProfilController::class, 'update']);

            $router->get('/posts', [PostController::class, 'index']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

            // Routes réservées au Gestionnaire et à l'Administrateur
            $router->group('', function (Router $router) {

                // Propriétaires
                $router->get('/proprietaires', [ProprietaireController::class, 'index']);
                $router->get('/proprietaires/@id:[0-9]+', [ProprietaireController::class, 'show']);
                $router->get('/proprietaires/@id:[0-9]+/edit', [ProprietaireController::class, 'edit']);
                $router->get('/proprietaires/create', [ProprietaireController::class, 'create']);
                $router->post('/proprietaires', [ProprietaireController::class, 'store']);
                $router->post('/proprietaires/@id:[0-9]+', [ProprietaireController::class, 'update']);
                $router->post('/proprietaires/@id:[0-9]+/delete', [ProprietaireController::class, 'delete']);

                // Animaux
                $router->get('/animaux/@id:[0-9]+', [AnimalController::class, 'show']);
                $router->get('/animaux/@id:[0-9]+/edit', [AnimalController::class, 'edit']);
                $router->post('/animaux/@id:[0-9]+/delete', [AnimalController::class, 'destroy']);
                $router->post('/animaux/@id:[0-9]+', [AnimalController::class, 'update']);

                // Consultations
                $router->get('/consultations', [ConsultationController::class, 'index']);
                $router->get('/consultations/new', [ConsultationController::class, 'create']);
                $router->post('/consultations', [ConsultationController::class, 'store']);

            }, [GestionnaireMiddleware::class]);

        }, [AuthMiddleware::class]);

        // API publique
        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }

}, [SecurityHeadersMiddleware::class]);
