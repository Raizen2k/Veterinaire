<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Client;
use flight\database\SimplePdo;
use flight\Engine;

class ClientController
{
    private const CLIENTS_PER_PAGE = 10;

    private $app;

    private $db;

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

    public function detailClient($id): void
    {
        $clientModel = new Client($this->db);
        $client = $clientModel->getClientById((int) $id);

        if ($client === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', [
                'message' => 'Client introuvable',
            ]);
            return;
        }

        $this->app->render('clients/detail', [
            'client' => $client,
        ]);
    }

    public function createForm(): void
    {
        $this->app->render('clients/nouveau', [
            'old' => [],
            'errors' => [],
        ]);
    }

    private function validateClientData(array $data): array
    {
        $errors = [];

        if (empty($data['nom'])) {
            $errors[] = 'Le nom est obligatoire.';
        }

        if (empty($data['prenom'])) {
            $errors[] = 'Le prénom est obligatoire.';
        }

        if (empty($data['telephone'])) {
            $errors[] = 'Le téléphone est obligatoire.';
        }

        if (empty($data['courriel'])) {
            $errors[] = 'Le courriel est obligatoire.';
        } elseif (!filter_var($data['courriel'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Le courriel n\'est pas valide.';
        }

        if (empty($data['adresse'])) {
            $errors[] = 'L\'adresse est obligatoire.';
        }

        return $errors;
    }

    public function storeClient(): void
    {
        $data = [
            'nom' => trim($this->app->request()->data->nom ?? ''),
            'prenom' => trim($this->app->request()->data->prenom ?? ''),
            'telephone' => trim($this->app->request()->data->telephone ?? ''),
            'courriel' => trim($this->app->request()->data->courriel ?? ''),
            'adresse' => trim($this->app->request()->data->adresse ?? ''),
        ];

        $errors = $this->validateClientData($data);

        if (!empty($errors)) {
            $this->app->response()->status(422);
            $this->app->render('clients/nouveau', [
                'old' => $data,
                'errors' => $errors,
            ]);
            return;
        }

        $clientModel = new Client($this->db);
        $clientModel->createClient($data);

        $this->app->redirect('/clients');
    }

    public function editForm($id): void
    {
        $clientModel = new Client($this->db);
        $client = $clientModel->getClientById((int) $id);

        if ($client === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', [
                'message' => 'Client introuvable',
            ]);
            return;
        }

        $this->app->render('clients/modifier', [
            'client' => $client,
            'old' => $client,
            'errors' => [],
        ]);
    }

    public function updateClient($id): void
    {
        $clientModel = new Client($this->db);
        $client = $clientModel->getClientById((int) $id);

        if ($client === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', [
                'message' => 'Client introuvable',
            ]);
            return;
        }

        $data = [
            'nom' => trim($this->app->request()->data->nom ?? ''),
            'prenom' => trim($this->app->request()->data->prenom ?? ''),
            'telephone' => trim($this->app->request()->data->telephone ?? ''),
            'courriel' => trim($this->app->request()->data->courriel ?? ''),
            'adresse' => trim($this->app->request()->data->adresse ?? ''),
        ];

        $errors = $this->validateClientData($data);

        if (!empty($errors)) {
            $this->app->response()->status(422);
            $this->app->render('clients/modifier', [
                'client' => $client,
                'old' => $data,
                'errors' => $errors,
            ]);
            return;
        }

        $clientModel->updateClient((int) $id, $data);

        $this->app->redirect('/clients/' . (int) $id);
    }

    /**
     * @param string|int $id
     */
    public function deleteClient($id): void
    {
        $clientModel = new Client($this->db);
        $client = $clientModel->getClientById((int) $id);

        if ($client === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', [
                'message' => 'Client introuvable',
            ]);
            return;
        }

        try {
            $clientModel->deleteClient((int) $id);
        } catch (\PDOException $e) {
            $this->app->response()->status(409);
            $this->app->render('clients/detail', [
                'client' => $client,
                'error' => 'Impossible de supprimer ce client car il est lié à des enregistrements existants.',
            ]);
            return;
        }

        $this->app->redirect('/clients');
    }
}
