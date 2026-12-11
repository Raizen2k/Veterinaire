<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ProfilController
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

    public function index(): void
    {
        $this->afficherProfil([], []);
    }

    public function modifier(): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }

        $data = $this->app->request()->data->getData();
        $old = [
            'nom_utilisateur' => trim((string) ($data['nom_utilisateur'] ?? '')),
            'courriel' => trim((string) ($data['courriel'] ?? '')),
        ];
        $errors = [];

        if ($old['nom_utilisateur'] === '') {
            $errors['nom_utilisateur'] = 'Le nom d’utilisateur est obligatoire.';
        } elseif (mb_strlen($old['nom_utilisateur']) > 100) {
            $errors['nom_utilisateur'] = 'Le nom d’utilisateur ne doit pas dépasser 100 caractères.';
        } elseif (!preg_match('/^[a-zA-Z0-9._-]+$/', $old['nom_utilisateur'])) {
            $errors['nom_utilisateur'] = 'Utilisez uniquement des lettres, chiffres, points, tirets et underscores.';
        }

        if ($old['courriel'] === '') {
            $errors['courriel'] = 'L’adresse e-mail est obligatoire.';
        } elseif (mb_strlen($old['courriel']) > 180) {
            $errors['courriel'] = 'L’adresse e-mail ne doit pas dépasser 180 caractères.';
        } elseif (!filter_var($old['courriel'], FILTER_VALIDATE_EMAIL)) {
            $errors['courriel'] = 'L’adresse e-mail n’est pas valide.';
        }

        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->afficherProfil($errors, [], $old);
            return;
        }

        $userId = $this->utilisateurId();
        if (!(new Utilisateur($this->db))->updateProfile(
            $userId,
            $old['nom_utilisateur'],
            $old['courriel']
        )) {
            $this->app->response()->status(409);
            $this->afficherProfil(
                ['courriel' => 'Ce nom d’utilisateur ou cette adresse e-mail est déjà utilisé.'],
                [],
                $old
            );
            return;
        }

        $this->session->set('user_nom_utilisateur', $old['nom_utilisateur']);
        $this->flash('success', 'Vos informations de profil ont été mises à jour.');
        $this->app->redirect('/profil');
    }

    public function changerMotDePasse(): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }

        $data = $this->app->request()->data->getData();
        $ancien = (string) ($data['ancien_mot_de_passe'] ?? '');
        $nouveau = (string) ($data['nouveau_mot_de_passe'] ?? '');
        $confirmation = (string) ($data['confirmation_mot_de_passe'] ?? '');
        $errors = [];
        $userId = $this->utilisateurId();
        $model = new Utilisateur($this->db);
        $hash = $model->findPasswordHashById($userId);

        if ($hash === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Utilisateur introuvable']);
            return;
        }

        if ($ancien === '' || !password_verify($ancien, $hash)) {
            $errors['ancien_mot_de_passe'] = 'L’ancien mot de passe est incorrect.';
        }
        if (strlen($nouveau) < 8) {
            $errors['nouveau_mot_de_passe'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        } elseif (strlen($nouveau) > 128) {
            $errors['nouveau_mot_de_passe'] = 'Le nouveau mot de passe ne doit pas dépasser 128 caractères.';
        }
        if ($confirmation !== $nouveau) {
            $errors['confirmation_mot_de_passe'] = 'Les deux mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->afficherProfil([], $errors);
            return;
        }

        if (!$model->updatePasswordHash($userId, password_hash($nouveau, PASSWORD_DEFAULT))) {
            $this->app->response()->status(500);
            $this->afficherProfil([], [
                'nouveau_mot_de_passe' => 'Le mot de passe n’a pas pu être modifié. Réessayez.',
            ]);
            return;
        }

        $this->flash('success', 'Votre mot de passe a été modifié.');
        $this->app->redirect('/profil');
    }

    /**
     * @param array<string, string> $profileErrors
     * @param array<string, string> $passwordErrors
     * @param array<string, string>|null $old
     */
    private function afficherProfil(
        array $profileErrors,
        array $passwordErrors,
        ?array $old = null
    ): void {
        $user = (new Utilisateur($this->db))->findById($this->utilisateurId());
        if ($user === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Utilisateur introuvable']);
            return;
        }

        $this->app->render('profil/index', [
            'utilisateur' => $user,
            'old' => $old ?? [
                'nom_utilisateur' => (string) $user['nom_utilisateur'],
                'courriel' => (string) $user['courriel'],
            ],
            'errors' => $profileErrors,
            'passwordErrors' => $passwordErrors,
        ]);
    }

    private function utilisateurId(): int
    {
        return (int) $this->session->get('user_id');
    }

    private function csrfValide(): bool
    {
        $submitted = $this->app->request()->data['csrf_token'] ?? null;
        $expected = $this->session->get('csrf_token');

        return is_string($submitted) && is_string($expected) && hash_equals($expected, $submitted);
    }

    private function flash(string $type, string $message): void
    {
        $this->session->set('global_flash', ['type' => $type, 'message' => $message]);
    }
}
