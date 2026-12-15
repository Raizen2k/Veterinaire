<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use App\Model\Utilisateur;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class UtilisateurController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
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

        $flash = $this->session->get('flash_utilisateur');
        $this->session->delete('flash_utilisateur');

        $this->app->render('utilisateurs/detail', [
            'utilisateur' => $utilisateur,
            'returnQuery' => $returnQuery,
            'csrf_token' => $this->csrfToken(),
            'flash' => is_array($flash) ? $flash : null,
        ]);
    }

    public function changerRole(string|int $id): void
    {
        $request = $this->app->request();
        $submitted = $request->data['csrf_token'] ?? null;
        $expected = $this->session->get('csrf_token');
        if (!is_string($submitted) || !is_string($expected) || $expected === '' || !hash_equals($expected, $submitted)) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }

        $utilisateurModel = new Utilisateur($this->db);
        $utilisateur = $utilisateurModel->findById((int) $id);
        if ($utilisateur === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Utilisateur introuvable']);
            return;
        }

        $nouveauRole = trim((string) ($request->data['role'] ?? ''));
        if (!in_array($nouveauRole, ['administrateur', 'veterinaire', 'accueil'], true)) {
            $this->session->set('flash_utilisateur', ['type' => 'error', 'message' => 'Rôle invalide.']);
            $this->app->redirect('/utilisateurs/' . (int) $id);
            return;
        }

        $adminId = (int) ($this->session->get('user_id') ?? 0);
        if ($adminId === (int) $id && $nouveauRole !== 'administrateur') {
            $this->session->set('flash_utilisateur', ['type' => 'error', 'message' => 'Vous ne pouvez pas retirer votre propre rôle administrateur.']);
            $this->app->redirect('/utilisateurs/' . (int) $id);
            return;
        }

        $ancienRole = (string) ($utilisateur['role'] ?? '');
        if ($ancienRole !== $nouveauRole && $utilisateurModel->updateRole((int) $id, $nouveauRole)) {
            (new AuditLog($this->db))->enregistrerAction(
                'changement_role',
                $adminId > 0 ? $adminId : null,
                'utilisateur',
                (int) $id,
                sprintf('ancien=%s, nouveau=%s', $ancienRole !== '' ? $ancienRole : 'aucun', $nouveauRole)
            );
            $this->session->set('flash_utilisateur', ['type' => 'success', 'message' => 'Le rôle a été mis à jour.']);
        }

        $this->app->redirect('/utilisateurs/' . (int) $id);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }

        return $token;
    }

}

