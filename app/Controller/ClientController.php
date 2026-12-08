<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use flight\database\SimplePdo;
use flight\Engine;

class ClientController
{
    private const CLIENTS_PER_PAGE = 10;

    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function listeClient(): void
    {
        $clientModel = new Client($this->db);
        $totalClients = $clientModel->countClients();
        $totalPages = max(1, (int) ceil($totalClients / self::CLIENTS_PER_PAGE));

        $requestedPage = $this->app->request()->query->page ?? 1;
        $page = filter_var(
            $requestedPage,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $currentPage = max(1, min(is_int($page) ? $page : 1, $totalPages));
        $offset = ($currentPage - 1) * self::CLIENTS_PER_PAGE;
        $clients = $clientModel->getClientsWithPagination(self::CLIENTS_PER_PAGE, $offset);

        $this->app->render('clients/liste', [
            'clients' => $clients,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'totalClients' => $totalClients,
            'previousPage' => $currentPage - 1,
            'nextPage' => $currentPage + 1,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function detailClient($id): void
    {
        $clientModel = new Client($this->db);
        $client = $clientModel->getClientById((int) $id);

        if ($client === null) {
            $this->app->halt(404, 'Client introuvable');
            return;
        }

        $this->app->render('clients/detail', [
            'client' => $client,
        ]);
    }
}
