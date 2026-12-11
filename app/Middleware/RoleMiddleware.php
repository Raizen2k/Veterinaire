<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Security\InternalRedirect;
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

    /**
     * @param array<int|string, mixed> $params
     */
    public function before(array $params): void
    {
        $roleUtilisateur = $this->session->get('user_role');

        if ($roleUtilisateur !== $this->roleAutorise) {
            $request = $this->app->request();
            $returnUrl = InternalRedirect::fromReferrer(
                $request->referrer,
                $request->scheme,
                $request->host,
                $request->base
            );

            $currentPath = parse_url($request->url, PHP_URL_PATH);
            $returnPath = $returnUrl === null
                ? null
                : parse_url($returnUrl, PHP_URL_PATH);

            if ($returnUrl === null || $returnPath === $currentPath) {
                $returnUrl = '/';
            }

            $this->app->response()->status(403);
            $this->app->render('errors/403', ['return_url' => $returnUrl]);
            // Envoyer la réponse avant de couper la chaîne : sans cela, le corps
            // rendu resterait dans l'objet Response et PHP renverrait un 200 vide.
            $this->app->response()->send();
            exit;
        }
    }
}
