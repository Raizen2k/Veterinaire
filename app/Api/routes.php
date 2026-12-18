<?php

/**
 * API routes (JSON).
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 */

use App\Api\V1\FactureControllerV1;
use flight\net\Router;

$router->group('/api/v1', function (Router $router): void {
    $router->get('/factures', [FactureControllerV1::class, 'lister']);
    $router->get('/factures/@id:[0-9]+', [FactureControllerV1::class, 'lire']);
});
