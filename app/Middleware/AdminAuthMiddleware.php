<?php

declare(strict_types=1);

namespace App\Middleware;

class AdminAuthMiddleware extends AuthMiddleware
{
    /**
     * Authentifie l'utilisateur sans exiger la validation de son adresse e-mail.
     * Le contrôle du rôle administrateur reste assuré séparément par RoleMiddleware.
     *
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        $this->beforeSansVerificationEmail($params);
    }
}
