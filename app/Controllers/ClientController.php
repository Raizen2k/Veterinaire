<?php

namespace App\Controllers;

use App\Models\Client;

class ClientController
{
    public static function listeClient(): void
    {
        $clients = Client::getAllClients();

        require dirname(__DIR__) . '/Views/clients/liste.php';
    }
}
