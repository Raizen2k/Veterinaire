<?php 

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class RoleMiddleware{
    private Engine $app;
    private Session $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function before(array $params): void
    {
       $roleAutorise = $params['role'] ?? null;

       $roleUtilisateur = $this->session->get('user_role');

       if($roleAutorise === null || $roleUtilisateur !== $roleAutorise){
        $this->app->halt(403,'Acces interdit');
       }
    }
}