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

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/hello', [HelloController::class, 'hello']);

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

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }
}, [SecurityHeadersMiddleware::class]);
