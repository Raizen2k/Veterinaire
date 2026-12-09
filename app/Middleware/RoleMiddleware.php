<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class RoleMiddleware
{
    private Engine $app;
    private Session $session;
    private string $roleAutorise;

    public function __construct(
        Engine $app,
        Session $session,
        string $roleAutorise
    ) {
        $this->app = $app;
        $this->session = $session;
        $this->roleAutorise = $roleAutorise;
    }

    public function before(array $params): void
    {
        $roleUtilisateur = $this->session->get('user_role');

        if ($roleUtilisateur !== $this->roleAutorise) {
            $this->app->halt(403, 'Accès interdit.');
        }
    }
}
