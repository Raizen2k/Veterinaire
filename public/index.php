<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Controllers\HelloController;

Flight::route('/', [HelloController::class, 'hello']);
Flight::route('/hello', [HelloController::class, 'hello']);

Flight::start();
