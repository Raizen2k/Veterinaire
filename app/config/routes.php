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
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;
use App\Controller\AuthController;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/hello', [HelloController::class, 'hello']);
    $router->get('/login', [AuthController::class, 'afficherFormulaire']);
    $router->post('/login', [AuthController::class, 'seConnecter']);
    $router->get('/logout', [AuthController::class, 'seDeconnecter']);


    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/clients', [ClientController::class, 'listeClient']);
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }
}, [SecurityHeadersMiddleware::class]);

$router->group('/test-auth', function (Router $router) {
    $router->get('', function () {
        echo 'Accès autorisé : utilisateur connecté.';
    });
}, [AuthMiddleware::class]);

$router->group('/test-role', function (Router $router) {
    $router->get('', function () {
        echo 'Accès autorisé : administrateur.';
    });
}, [
    new RoleMiddleware($app, $session, 'administrateur')
]);

