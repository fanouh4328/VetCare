
<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 */
/** @var \flight\Engine $app */
/** @var \App\Utils\Config $config */

use App\Controller\AdminController;
use App\Controller\AdminTableauBordController;
use App\Controller\AnimalController;
use App\Controller\AuthController;
use App\Controller\ConsultationController;
use App\Controller\RendezVousController;
use App\Controller\CorbeilleController;
use App\Controller\FactureController;
use App\Controller\HomeController;
use App\Controller\MedicamentController;
use App\Controller\MotDePasseOublieController;
use App\Controller\PreferencesController;
use App\Controller\PostController;
use App\Controller\ProfilController;
use App\Controller\ProprietaireController;
use App\Controller\SecretaireController;
use App\Controller\VerificationEmailController;
use App\Controller\VeterinaireController;
use App\Controller\ClientController;
use App\Middleware\ClientMiddleware;
use App\Middleware\AdministrateurMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\GestionnaireMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\SecretaireMiddleware;
use App\Middleware\VeterinaireMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config, $app) {

    if (DatabaseFactory::isEnabled($config)) {

        // Routes publiques
        $router->get('/login', [AuthController::class, 'index']);
        $router->post('/login', [AuthController::class, 'login']);
        $router->post('/logout', [AuthController::class, 'logout']);

        // Mot de passe oublié (public)
        $router->get('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'index']);
        $router->post('/mot-de-passe-oublie', [MotDePasseOublieController::class, 'envoyer']);
        $router->get('/reinitialiser/@jeton', [MotDePasseOublieController::class, 'formulaire']);
        $router->post('/reinitialiser/@jeton', [MotDePasseOublieController::class, 'reinitialiser']);

        // Vérification de l'adresse e-mail (public : le lien reçu fait foi)
        $router->get('/verifier-email/@jeton', [VerificationEmailController::class, 'confirmer']);

        // Routes accessibles à tout utilisateur connecté
        $router->group('', function (Router $router) {

            // Accueil
            $router->get('/', [HomeController::class, 'index']);
                        // Espace client : accueil, animaux, clients, rendez-vous
            $router->group('/client', function (Router $router) {
                $router->get('/accueil', [ClientController::class, 'index']);
                $router->get('/animaux/create', [ClientController::class, 'animalCreate']);
                $router->post('/animaux', [ClientController::class, 'animalStore']);
                $router->get('/clients/create', [ClientController::class, 'clientCreate']);
                $router->post('/clients', [ClientController::class, 'clientStore']);
                $router->get('/rendez-vous', [ClientController::class, 'rendezVous']);
                $router->post('/rendez-vous', [ClientController::class, 'rdvStore']);
            }, [ClientMiddleware::class]);

            // Profil de l'utilisateur connecté
            $router->get('/profil', [ProfilController::class, 'index']);
            $router->post('/profil/infos', [ProfilController::class, 'updateInfos']);
            $router->post('/profil/mot-de-passe', [ProfilController::class, 'updateMotDePasse']);
            $router->post('/profil/email/renvoyer', [ProfilController::class, 'renvoyerVerification']);

            // Préférences de l'utilisateur connecté (langue, notifications)
            $router->get('/preferences', [PreferencesController::class, 'index']);
            $router->post('/preferences', [PreferencesController::class, 'enregistrer']);

            // Posts
            $router->get('/posts', [PostController::class, 'index']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

            // Routes réservées au Gestionnaire et à l'Administrateur
            $router->group('', function (Router $router) {

                // Propriétaires
                $router->get('/proprietaires', [ProprietaireController::class, 'index']);
                $router->get('/proprietaires/export', [ProprietaireController::class, 'export']);
                // Corbeille commune (animaux, propriétaires, médicaments)
                $router->get('/corbeille', [CorbeilleController::class, 'index']);

                $router->post('/proprietaires/@id:[0-9]+/restaurer', [ProprietaireController::class, 'restaurer']);
                $router->get('/proprietaires/@id:[0-9]+', [ProprietaireController::class, 'show']);
                $router->get('/proprietaires/@id:[0-9]+/edit', [ProprietaireController::class, 'edit']);
                $router->get('/proprietaires/create', [ProprietaireController::class, 'create']);
                $router->post('/proprietaires', [ProprietaireController::class, 'store']);
                $router->post('/proprietaires/@id:[0-9]+', [ProprietaireController::class, 'update']);
                $router->post('/proprietaires/@id:[0-9]+/delete', [ProprietaireController::class, 'delete']);

                // Animaux : liste, ajout, détail, modification, suppression
                $router->get('/animaux', [AnimalController::class, 'index']);
                $router->get('/animaux/create', [AnimalController::class, 'create']);
                $router->post('/animaux', [AnimalController::class, 'store']);
                $router->get('/animaux/@id:[0-9]+', [AnimalController::class, 'show']);
                $router->get('/animaux/@id:[0-9]+/edit', [AnimalController::class, 'edit']);
                $router->post('/animaux/@id:[0-9]+/delete', [AnimalController::class, 'destroy']);
                $router->post('/animaux/@id:[0-9]+/restaurer', [AnimalController::class, 'restaurer']);
                $router->post('/animaux/@id:[0-9]+', [AnimalController::class, 'update']);

                // Suivi des rendez-vous en lecture seule (vétérinaire et secrétariat)
                $router->get('/consultations/suivi-rendez-vous', [ConsultationController::class, 'suiviRendezVous']);

                // Lecture d'une facture (vétérinaire et secrétariat)
                $router->get('/factures/@id:[0-9]+', [FactureController::class, 'show']);

                // Stock de médicaments : liste et détail (tout le personnel soignant)
                $router->get('/medicaments', [MedicamentController::class, 'index']);
                $router->get('/medicaments/@id:[0-9]+', [MedicamentController::class, 'show']);
                $router->post('/medicaments/@id:[0-9]+/restaurer', [MedicamentController::class, 'restaurer']);

            }, [GestionnaireMiddleware::class]);

            // Consultations : liste, détail, statut et export PDF
            $router->group('', function (Router $router) {
                $router->get('/consultations', [ConsultationController::class, 'index']);
                $router->get('/consultations/@id:[0-9]+', [ConsultationController::class, 'show']);
                $router->post('/consultations/@id:[0-9]+/statut', [ConsultationController::class, 'changerStatut']);
                $router->post('/consultations/@id:[0-9]+/prescriptions', [ConsultationController::class, 'ajouterPrescription']);
                $router->get('/consultations/@id:[0-9]+/export-pdf', [ConsultationController::class, 'exportPdf']);
                $router->post('/consultations/@id:[0-9]+/facturer', [FactureController::class, 'createFromConsultation']);

                // Rendez-vous (créneaux) : prise de rendez-vous
                $router->get('/consultations/rendez-vous', [RendezVousController::class, 'index']);
                $router->post('/consultations/rendez-vous', [RendezVousController::class, 'reserver']);

                // Tableau de bord et planning du vétérinaire
                $router->get('/veterinaire/tableau-bord', [VeterinaireController::class, 'index']);
                $router->get('/veterinaire/planning', [VeterinaireController::class, 'planning']);
            }, [VeterinaireMiddleware::class]);

            // Consultations : création, modification, suppression et prescriptions (vétérinaire)
            $router->group('', function (Router $router) {
                $router->get('/consultations/new', [ConsultationController::class, 'create']);
                $router->post('/consultations', [ConsultationController::class, 'store']);
                $router->get('/consultations/@id:[0-9]+/edit', [ConsultationController::class, 'edit']);
                $router->post('/consultations/@id:[0-9]+/delete', [ConsultationController::class, 'destroy']);
                $router->post('/consultations/@id:[0-9]+/prescriptions/valider', [ConsultationController::class, 'validerPrescription']);
                $router->post('/consultations/@id:[0-9]+', [ConsultationController::class, 'update']);
            }, [VeterinaireMiddleware::class]);

            // Facturation et paiements : secrétaire et administrateur
            $router->group('', function (Router $router) {
                $router->get('/factures', [FactureController::class, 'index']);
                $router->get('/factures/create', [FactureController::class, 'create']);
                $router->post('/factures', [FactureController::class, 'store']);
                $router->get('/factures/@id:[0-9]+/edit', [FactureController::class, 'edit']);
                $router->get('/factures/@id:[0-9]+/export', [FactureController::class, 'exportCsv']);
                $router->post('/factures/@id:[0-9]+/statut', [FactureController::class, 'updateStatut']);
                $router->post('/factures/@id:[0-9]+/paiements', [FactureController::class, 'ajouterPaiement']);
                $router->post('/factures/@id:[0-9]+/delete', [FactureController::class, 'destroy']);
                $router->post('/factures/@id:[0-9]+', [FactureController::class, 'update']);
                $router->get('/paiements', [FactureController::class, 'paiements']);
            }, [SecretaireMiddleware::class]);

            // Espace secrétariat : tableau de bord, clients, stock et médicaments
            $router->group('', function (Router $router) {
                $router->get('/secretaire/tableau-bord', [SecretaireController::class, 'tableauBord']);
                $router->get('/secretaire/clients', [SecretaireController::class, 'clients']);
                $router->get('/stock/mouvements', [SecretaireController::class, 'mouvementsStock']);
                $router->post('/stock/mouvements', [SecretaireController::class, 'enregistrerMouvement']);

                // Gestion des médicaments et du stock : secrétariat et administrateur
                $router->get('/medicaments/create', [MedicamentController::class, 'create']);
                $router->post('/medicaments', [MedicamentController::class, 'store']);
                $router->get('/medicaments/@id:[0-9]+/edit', [MedicamentController::class, 'edit']);
                $router->post('/medicaments/@id:[0-9]+/delete', [MedicamentController::class, 'destroy']);
                $router->post('/medicaments/@id:[0-9]+/mouvements', [MedicamentController::class, 'ajouterMouvement']);
                $router->post('/medicaments/@id:[0-9]+', [MedicamentController::class, 'update']);
            }, [SecretaireMiddleware::class]);

            // Suppressions définitives et partie Administration : administrateur
            $router->group('', function (Router $router) {

                $router->post('/proprietaires/@id:[0-9]+/supprimer', [ProprietaireController::class, 'supprimerDefinitivement']);
                $router->post('/animaux/@id:[0-9]+/supprimer', [AnimalController::class, 'supprimerDefinitivement']);
                $router->post('/medicaments/@id:[0-9]+/supprimer', [MedicamentController::class, 'supprimerDefinitivement']);

                // Administration
                $router->get('/admin/tableau-bord', [AdminTableauBordController::class, 'index']);
                $router->get('/admin/comptes', [AdminController::class, 'comptes']);
                $router->get('/admin/comptes/create', [AdminController::class, 'createCompte']);
                $router->post('/admin/comptes', [AdminController::class, 'storeCompte']);
                $router->get('/admin/comptes/@id:[0-9]+/edit', [AdminController::class, 'editCompte']);
                $router->post('/admin/comptes/@id:[0-9]+/delete', [AdminController::class, 'deleteCompte']);
                $router->post('/admin/comptes/@id:[0-9]+', [AdminController::class, 'updateCompte']);
                $router->get('/admin/journal', [AdminController::class, 'journal']);
                $router->get('/admin/roles', [AdminController::class, 'roles']);

            }, [AdministrateurMiddleware::class]);

        }, [AuthMiddleware::class]);

        // API
        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });

        // Page 404 : route de secours, toujours en dernier
        $router->map('/*', function () use ($app) {
            $app->response()->status(404);
            $app->render('errors/404');
        });
    }

}, [SecurityHeadersMiddleware::class]);
