<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use App\Model\Animal;
use App\Model\Client;
use App\Model\Facture;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ClientController
{
    private const CLIENTS_PER_PAGE = 10;

    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function listeClient(): void
    {
        $query = $this->app->request()->query->getData();
        $clientModel = new Client($this->db);
        $search = mb_substr(trim((string) ($query['search'] ?? '')), 0, 100);

        $sortAllowed = ['nom', 'prenom', 'telephone', 'courriel', 'adresse'];
        $sortParam = (string) ($query['sort'] ?? 'nom');
        $sort = in_array($sortParam, $sortAllowed, true) ? $sortParam : 'nom';
        $dir = strtolower((string) ($query['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $filters = [
            'search' => $search,
            'sort' => $sort,
            'dir' => $dir,
        ];

        $totalClients = $clientModel->countClientsFiltres($filters);
        $totalPages = max(1, (int) ceil($totalClients / self::CLIENTS_PER_PAGE));

        $requestedPage = $query['page'] ?? 1;
        $page = filter_var(
            $requestedPage,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $currentPage = max(1, min(is_int($page) ? $page : 1, $totalPages));
        $offset = ($currentPage - 1) * self::CLIENTS_PER_PAGE;
        $clients = $clientModel->searchClientsFiltres($filters, self::CLIENTS_PER_PAGE, $offset);
        $queryParams = [
            'search' => $search,
        ];
        $queryString = http_build_query(array_filter(
            $queryParams,
            static fn ($value) => $value !== null && $value !== ''
        ));

        $this->app->render('clients/liste', [
            'clients' => $clients,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'totalClients' => $totalClients,
            'previousPage' => $currentPage - 1,
            'nextPage' => $currentPage + 1,
            'search' => $search,
            'sort' => $sort,
            'dir' => $dir,
            'queryString' => $queryString,
            'returnQuery' => http_build_query([
                'search' => $search,
                'sort' => $sort,
                'dir' => strtolower($dir),
                'page' => $currentPage,
            ]),
            'global_flash' => $this->session->get('global_flash'),
            'flash' => $this->prendreFlash(),
            'error' => $this->prendreErreur(),
        ]);
    }

    public function detailClient(string|int $id): void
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
            'animaux' => (new Animal($this->db))->getAnimauxDuClient((int) $client->id),
            'factures' => (new Facture($this->db))->getFacturesDuClient(
                (int) $client->id,
                $this->session->get('user_role') === 'administrateur'
                    ? null
                    : (int) $this->session->get('user_id')
            ),
            'flash' => $this->prendreFlash(),
            'returnUrl' => $this->returnUrl(),
            'returnQuery' => $this->validatedReturnQuery(),
            'error' => $this->prendreErreur(),
            'global_flash' => $this->session->get('global_flash'),
        ]);
    }

    public function createForm(): void
    {
        $returnQuery = http_build_query($this->currentListQuery());
        $this->app->render('clients/nouveau', [
            'old' => [],
            'errors' => [],
            'csrf_token' => $this->session->get('csrf_token'),
            'flash' => $this->prendreFlash(),
            'returnQuery' => $returnQuery,
        ]);
    }

    /**
     * @param array<string, string> $data
     * @return array<string, string>
     */
    private function validateClientData(array $data): array
    {
        $errors = [];

        if ($data['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($data['nom']) > 100) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($data['prenom'] === '') {
            $errors['prenom'] = 'Le prénom est obligatoire.';
        } elseif (mb_strlen($data['prenom']) > 100) {
            $errors['prenom'] = 'Le prénom ne doit pas dépasser 100 caractères.';
        }

        if ($data['telephone'] === '') {
            $errors['telephone'] = 'Le téléphone est obligatoire.';
        } elseif (mb_strlen($data['telephone']) > 30) {
            $errors['telephone'] = 'Le téléphone ne doit pas dépasser 30 caractères.';
        }

        if ($data['courriel'] === '') {
            $errors['courriel'] = 'Le courriel est obligatoire.';
        } elseif (mb_strlen($data['courriel']) > 180) {
            $errors['courriel'] = 'Le courriel ne doit pas dépasser 180 caractères.';
        } elseif (!filter_var($data['courriel'], FILTER_VALIDATE_EMAIL)) {
            $errors['courriel'] = 'Le courriel n\'est pas valide.';
        }

        if ($data['adresse'] === '') {
            $errors['adresse'] = 'L\'adresse est obligatoire.';
        } elseif (mb_strlen($data['adresse']) > 255) {
            $errors['adresse'] = 'L\'adresse ne doit pas dépasser 255 caractères.';
        }

        return $errors;
    }

    public function storeClient(): void
    {
        $returnQuery = http_build_query($this->currentListQuery());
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
                'csrf_token' => $this->session->get('csrf_token'),
                'flash' => $this->prendreFlash(),
                'returnQuery' => $returnQuery,
            ]);
            return;
        }

        $clientModel = new Client($this->db);
        $clientModel->createClient($data);
        $this->flash('success', 'Le client a été créé.');
        $this->app->redirect($this->urlWithCurrentQuery('/clients'));
    }

    public function editForm(string|int $id): void
    {
        $returnQuery = $this->validatedReturnQuery();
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
            'csrf_token' => $this->session->get('csrf_token'),
            'flash' => $this->prendreFlash(),
            'returnQuery' => $returnQuery,
        ]);
    }

    public function updateClient(string|int $id): void
    {
        $returnQuery = $this->validatedReturnQuery();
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
                'csrf_token' => $this->session->get('csrf_token'),
                'flash' => $this->prendreFlash(),
                'returnQuery' => $returnQuery,
            ]);
            return;
        }

        $clientModel->updateClient((int) $id, $data);
        $this->flash('success', 'Les coordonnées du client ont été mises à jour.');
        $this->app->redirect($this->urlWithCurrentQuery('/clients/' . (int) $id));
    }

    /**
     * @param string|int $id
     */
    public function deleteClient($id): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }

        $clientModel = new Client($this->db);
        $client = $clientModel->getClientById((int) $id);

        if ($client === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', [
                'message' => 'Client introuvable',
            ]);
            return;
        }

        if (!$clientModel->softDeleteClient((int) $id)) {
            $this->erreur('Le client n’a pas pu être archivé. Rechargez la page et réessayez.');
            $this->app->redirect($this->urlWithCurrentQuery('/clients/' . (int) $id));
            return;
        }
        $userId = $this->session->get('user_id');
        (new AuditLog($this->db))->enregistrerAction(
            'suppression_logique',
            $userId !== null ? (int) $userId : null,
            'client',
            (int) $id,
            trim((string) $client->prenom . ' ' . (string) $client->nom)
        );
        $this->flash('success', 'Le client a été archivé.');
        $this->app->redirect($this->urlWithCurrentQuery('/clients'));
    }

    /**
     * @param string|int $id
     */
    public function hardDeleteClient($id): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }

        $clientModel = new Client($this->db);
        $client = $clientModel->getClientById((int) $id, true);
        if ($client === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Client introuvable']);
            return;
        }

        try {
            $deleted = $clientModel->hardDeleteClient((int) $id);
        } catch (\PDOException $exception) {
            $deleted = false;
        }

        if (!$deleted) {
            $this->erreur('Suppression définitive impossible : ce client possède des animaux ou des factures. Archivez-le plutôt pour conserver l’historique.');
            $this->app->redirect($this->urlWithCurrentQuery('/clients'));
            return;
        }
        $userId = $this->session->get('user_id');
        (new AuditLog($this->db))->enregistrerAction(
            'suppression_definitive',
            $userId !== null ? (int) $userId : null,
            'client',
            (int) $id,
            trim((string) $client->prenom . ' ' . (string) $client->nom)
        );
        $this->flash('success', 'Le client a été supprimé définitivement.');
        $this->app->redirect($this->urlWithCurrentQuery('/clients'));
    }

    private function flash(string $type, string $message): void
    {
        $this->session->set('flash_client', ['type' => $type, 'message' => $message]);
        $this->session->set('global_flash', ['type' => $type, 'message' => $message]);
    }

    private function erreur(string $message): void
    {
        $this->session->set('erreur_client', $message);
    }

    private function prendreErreur(): ?string
    {
        $message = $this->session->get('erreur_client');
        $this->session->delete('erreur_client');
        return is_string($message) ? $message : null;
    }

    /** @return array{type: string, message: string}|null */
    private function prendreFlash(): ?array
    {
        $flash = $this->session->get('flash_client');
        $this->session->delete('flash_client');
        return is_array($flash) && isset($flash['type'], $flash['message'])
            ? ['type' => (string) $flash['type'], 'message' => (string) $flash['message']]
            : null;
    }

    private function returnUrl(): string
    {
        return $this->urlWithCurrentQuery('/clients');
    }

    private function urlWithCurrentQuery(string $path): string
    {
        $query = $this->app->request()->query->getData();
        $search = mb_substr(trim((string) ($query['search'] ?? '')), 0, 100);
        $sortParam = (string) ($query['sort'] ?? 'nom');
        $sort = in_array($sortParam, ['nom', 'prenom', 'telephone', 'courriel', 'adresse'], true)
            ? $sortParam
            : 'nom';
        $dir = strtolower((string) ($query['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $query = array_filter([
            'search' => $search,
            'sort' => $sort,
            'dir' => $dir,
            'page' => is_int($page) ? $page : 1,
        ], static fn ($value) => $value !== null && $value !== '');
        return $path . ($query !== [] ? '?' . http_build_query($query) : '');
    }

    private function validatedReturnQuery(): string
    {
        return http_build_query($this->currentListQuery());
    }

    /** @return array{search: string, sort: string, dir: string, page: int} */
    private function currentListQuery(): array
    {
        $query = $this->app->request()->query->getData();
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return [
            'search' => mb_substr(trim((string) ($query['search'] ?? '')), 0, 100),
            'sort' => in_array((string) ($query['sort'] ?? 'nom'), ['nom', 'prenom', 'telephone', 'courriel', 'adresse'], true)
                ? (string) ($query['sort'] ?? 'nom')
                : 'nom',
            'dir' => strtolower((string) ($query['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc',
            'page' => is_int($page) ? $page : 1,
        ];
    }

    private function csrfValide(): bool
    {
        $soumis = $this->app->request()->data['csrf_token'] ?? null;
        $attendu = $this->session->get('csrf_token');

        return is_string($soumis) && is_string($attendu) && hash_equals($attendu, $soumis);
    }
}
