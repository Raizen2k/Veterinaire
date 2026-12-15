<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Security\InternalRedirect;
use flight\Engine;
use flight\Session;
use App\Model\Utilisateur;

class AuthMiddleware
{
    private Engine $app;
    private Session $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }
    /**
 * @param array<string, mixed> $params
 */
    public function before(array $params): void
    {
        $userId = $this->session->get('user_id');

        if ($userId === null) {
            $request = $this->app->request();
            $returnUrl = $request->method === 'GET'
                ? InternalRedirect::sanitize($request->url)
                : null;

            if ($returnUrl === null) {
                $this->session->delete('auth_return_to');
            } else {
                $this->session->set('auth_return_to', $returnUrl);
            }

            $this->app->redirect('/login');
            exit;
        }
    }
}
