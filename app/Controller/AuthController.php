<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use App\Security\InternalRedirect;
use flight\Engine;
use flight\Session;

class AuthController
{
    private Engine $app;
    private Session $session;
    private Utilisateur $utilisateurModel;

    public function __construct(Engine $app, Session $session, Utilisateur $utilisateurModel)
    {
        $this->app = $app;
        $this->session = $session;
        $this->utilisateurModel = $utilisateurModel;
    }

    public function afficherFormulaire(): void
    {
        $this->app->render('auth/login', ['csrf_token' => $this->csrfToken()]);
    }

    public function seConnecter(): void
    {
        $request = $this->app->request();
        if (!$this->validCsrfToken($request->data['csrf_token'] ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }

        $identifiant = trim((string) ($request->data['identifiant'] ?? ''));
        $motDePasse = (string) ($request->data['mot_de_passe'] ?? '');

        $utilisateur = $this->utilisateurModel->findByIdentifiant($identifiant);

        if ($utilisateur === null || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
            $this->app->response()->status(401);
            $this->app->render('auth/login', [
                'identifiant' => $identifiant,
                'login_error' => 'Identifiant ou mot de passe incorrect.',
                'csrf_token' => $this->csrfToken(),
            ]);
            return;
        }

        $returnUrl = InternalRedirect::sanitize($this->session->get('auth_return_to')) ?? '/';
        $this->session->delete('auth_return_to');
        $csrfToken = $this->session->get('csrf_token');

        // Regenerer l'identifiant de session
        $this->session->regenerate(true);

        //Enregistrer les info de l'user
        $this->session->set('user_id', $utilisateur['id']);
        $this->session->set('user_role', $utilisateur['role']);
        $this->session->set('user_nom_utilisateur', $utilisateur['nom_utilisateur']);
        if (is_string($csrfToken)) {
            $this->session->set('csrf_token', $csrfToken);
        }

        $this->app->redirect($returnUrl);
    }

    public function seDeconnecter(): void
    {
        if (!$this->validCsrfToken($this->app->request()->data['csrf_token'] ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }

        $this->session->clear();

        $this->session->regenerate(true);

        $this->app->redirect('/login');
    }

    public function creerCompte(): void
    {
        $requestData = $this->app->request()->data;
        if (!$this->validCsrfToken($requestData['csrf_token'] ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }

        $nomUtilisateur = trim((string) ($requestData['nom_utilisateur'] ?? ''));
        $courriel = trim((string) ($requestData['courriel'] ?? ''));
        $motDePasse = (string) ($requestData['mot_de_passe'] ?? '');
        $roleId = filter_var($requestData['role_id'] ?? null, FILTER_VALIDATE_INT);

    if (
        $nomUtilisateur === '' ||
        !filter_var($courriel, FILTER_VALIDATE_EMAIL) ||
            strlen($motDePasse) < 8 ||
            !in_array($roleId, [1, 2, 3], true)
        ) {
            $this->app->halt(400, 'Informations invalides.');
            return;
        }

        $this->session->set('compte_en_attente', [
        'nom_utilisateur' => $nomUtilisateur,
        'courriel' => $courriel,
        'mot_de_passe' => password_hash($motDePasse, PASSWORD_DEFAULT),
        'role_id' => $roleId
        ]);

        $this->app->render('auth/validation-compte', [
        'nom_utilisateur' => $nomUtilisateur,
        'courriel' => $courriel,
        'role' => [
            1 => 'Administrateur',
            2 => 'Vétérinaire',
            3 => 'Accueil'
        ][$roleId],
        'csrf_token' => $this->csrfToken()
        ]);
    }

    public function confirmerCreation(): void
    {
        if (!$this->validCsrfToken($this->app->request()->data['csrf_token'] ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }
        $compte = $this->session->get('compte_en_attente');

    if ($compte === null) {
        $this->app->redirect('/utilisateurs/nouveau');
        return;
    }

    $succes = $this->utilisateurModel->creer(
        $compte['nom_utilisateur'],
        $compte['courriel'],
        $compte['mot_de_passe'],
        $compte['role_id']
    );

    $this->session->delete('compte_en_attente');

    if (!$succes) {
        $this->app->halt(409, 'Ce nom d’utilisateur ou cette adresse e-mail existe déjà.');
        return;
    }

        $this->app->redirect('/utilisateurs/nouveau');
    }
    public function afficherFormulaireCreation(): void
    {
        $this->app->render('auth/creer-compte', ['csrf_token' => $this->csrfToken()]);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }
        return $token;
    }

    private function validCsrfToken(mixed $submitted): bool
    {
        $token = $this->session->get('csrf_token');
        return is_string($submitted) && is_string($token) && hash_equals($token, $submitted);
    }

}
