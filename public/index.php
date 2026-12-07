<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Controllers\HelloController;
use App\Controllers\ClientController;

Flight::route('/', [HelloController::class, 'hello']);
Flight::route('/hello', [HelloController::class, 'hello']);
Flight::route('/clients', [ClientController::class, 'listeClient']);

Flight::start();
