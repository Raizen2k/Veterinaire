<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\ClientController;
use App\Controller\ProduitController;
use App\Controller\AuthController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;
use App\Controller\UtilisateurController;

$router->group('', function (Router $router) use ($config, $app, $session) {

    // Pages publiques
    $router->get('/', [HomeController::class, 'index']);

    // Authentification
    $router->get('/login', [AuthController::class, 'afficherFormulaire']);
    $router->post('/login', [AuthController::class, 'seConnecter']);
    $router->post('/logout', [AuthController::class, 'seDeconnecter']);

    if (DatabaseFactory::isEnabled($config)) {

        // Clients : utilisateurs authentifiés (les trois rôles métier)
        $router->group('/clients', function (Router $router) {

            $router->get('', [ClientController::class, 'listeClient']);
            $router->get('/nouveau', [ClientController::class, 'createForm']);
            $router->post('/nouveau', [ClientController::class, 'storeClient']);

            $router->get('/@id:[0-9]+', [ClientController::class, 'detailClient']);

            $router->get('/@id:[0-9]+/modifier', [ClientController::class, 'editForm']);
            $router->post('/@id:[0-9]+/modifier', [ClientController::class, 'updateClient']);

            $router->post('/@id:[0-9]+/supprimer', [ClientController::class, 'deleteClient']);

        }, [AuthMiddleware::class]);

        // Catalogue des produits et prestations : lecture pour tous, écriture pour le gestionnaire
        $router->group('/produits', function (Router $router) use ($app, $session) {
            $router->get('', [ProduitController::class, 'listeProduits']);
            $router->get('/@id:[0-9]+', [ProduitController::class, 'detailProduit']);

            $gestionnaireOnly = [new RoleMiddleware($app, $session, 'gestionnaire')];
            $router->get('/nouveau', [ProduitController::class, 'newForm'])->addMiddleware($gestionnaireOnly);
            $router->post('/nouveau', [ProduitController::class, 'createProduit'])->addMiddleware($gestionnaireOnly);
            $router->get('/@id:[0-9]+/modifier', [ProduitController::class, 'editForm'])->addMiddleware($gestionnaireOnly);
            $router->post('/@id:[0-9]+/modifier', [ProduitController::class, 'updateProduit'])->addMiddleware($gestionnaireOnly);
        }, [AuthMiddleware::class]);

        // Gestion des utilisateurs : administrateur uniquement
        // Gestion des utilisateurs : administrateur uniquement
        $router->group('/utilisateurs', function (Router $router) {

            $router->get('', [UtilisateurController::class, 'listeUtilisateur']);
            $router->get('/@id:[0-9]+', [UtilisateurController::class, 'detailUtilisateur']);

            $router->get('/nouveau', [AuthController::class, 'afficherFormulaireCreation']);
            $router->post('/nouveau', [AuthController::class, 'creerCompte']);
            $router->post('/confirmer', [AuthController::class, 'confirmerCreation']);

        }, [
            AuthMiddleware::class,
            new RoleMiddleware($app, $session, 'administrateur')
        ]);
    }

}, [SecurityHeadersMiddleware::class]);
