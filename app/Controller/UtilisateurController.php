<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use flight\database\SimplePdo;
use flight\Engine;

class UtilisateurController
{
    private Engine $app;
    private SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function listeUtilisateur(): void
    {
        $utilisateurModel = new Utilisateur($this->db);
        $query = $this->app->request()->query->getData();
        $search = mb_substr(trim((string) ($query['search'] ?? '')), 0, 100);
        $roleParam = (string) ($query['role'] ?? '');
        $role = in_array($roleParam, ['administrateur', 'veterinaire', 'accueil'], true) ? $roleParam : null;
        $sortAllowed = ['nom_utilisateur', 'courriel', 'role'];
        $sortParam = (string) ($query['sort'] ?? 'nom_utilisateur');
        $sort = in_array($sortParam, $sortAllowed, true) ? $sortParam : 'nom_utilisateur';
        $dir = strtolower((string) ($query['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $filters = [
            'search' => $search,
            'role' => $role,
            'sort' => $sort,
            'dir' => $dir,
        ];

        $perPage = 10;
        $total = $utilisateurModel->countUsers($filters);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $requestedPage = filter_var(
            $query['page'] ?? 1,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $page = max(1, min(is_int($requestedPage) ? $requestedPage : 1, $totalPages));
        $offset = ($page - 1) * $perPage;
        $utilisateurs = $utilisateurModel->searchUsers($filters, $perPage, $offset);
        $queryString = http_build_query(array_filter([
            'search' => $search,
            'role' => $role,
        ], static fn ($value) => $value !== null && $value !== ''));
        $returnQuery = http_build_query([
            'search' => $search,
            'role' => $role,
            'sort' => $sort,
            'dir' => strtolower($dir),
            'page' => $page,
        ]);

        $this->app->render('utilisateurs/liste', [
            'utilisateurs' => $utilisateurs,
            'totalUtilisateurs' => $total,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'previousPage' => $page - 1,
            'nextPage' => $page + 1,
            'search' => $search,
            'role' => $role,
            'sort' => $sort,
            'dir' => $dir,
            'queryString' => $queryString,
            'returnQuery' => $returnQuery,
        ]);
    }


    public function detailUtilisateur(string|int $id): void
    {
        $returnQuery = http_build_query($this->app->request()->query->getData());
        $utilisateurModel = new Utilisateur($this->db);
        $utilisateur = $utilisateurModel->findById((int) $id);

        if ($utilisateur === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', [
                'message' => 'Utilisateur introuvable',
            ]);
            return;
        }

        $this->app->render('utilisateurs/detail', [
            'utilisateur' => $utilisateur,
            'returnQuery' => $returnQuery,
        ]);
    }

}

