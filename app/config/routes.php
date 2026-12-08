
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
use App\Controller\HelloController;
use App\Controller\PostController;
use App\Controller\AuthController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config, $app, $session) {

    $router->get('/', [HomeController::class, 'index']);
    $router->get('/hello', [HelloController::class, 'hello']);

    // Authentification
    $router->get('/login', [AuthController::class, 'afficherFormulaire']);
    $router->post('/login', [AuthController::class, 'seConnecter']);
    $router->get('/logout', [AuthController::class, 'seDeconnecter']);
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/clients', [ClientController::class, 'listeClient']);
        $router->get('/clients/nouveau', [ClientController::class, 'createForm']);
        $router->get('/clients/@id:[0-9]+', [ClientController::class, 'detailClient']);
        $router->post('/clients/nouveau', [ClientController::class, 'storeClient']);
        $router->get('/clients/@id:[0-9]+/modifier', [ClientController::class, 'editForm']);
        $router->post('/clients/@id:[0-9]+/modifier', [ClientController::class, 'updateClient']);
        $router->post('/clients/@id:[0-9]+/supprimer', [ClientController::class, 'deleteClient']);
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

    if (DatabaseFactory::isEnabled($config)) {

        // Clients : tous les utilisateurs connectés
        $router->group('/clients', function (Router $router) {
            $router->get('', [ClientController::class, 'listeClient']);
        }, [
            AuthMiddleware::class
        ]);

        // Posts : administrateur uniquement
        $router->group('/posts', function (Router $router) {
            $router->get('', [PostController::class, 'index']);
            $router->get('/@id:[0-9]+', [PostController::class, 'show']);
        }, [
            AuthMiddleware::class,
            new RoleMiddleware($app, $session, 'administrateur')
        ]);

        // API : tous les utilisateurs connectés
        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        }, [
            AuthMiddleware::class
        ]);
    }
}, [SecurityHeadersMiddleware::class]);
