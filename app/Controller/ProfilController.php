<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use App\Model\EmailVerificationToken;
use App\Utils\Config;
use App\Utils\MailSimulator;
use App\Model\UserPreference;

class ProfilController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;
    private EmailVerificationToken $emailVerificationTokenModel;
    private Config $config;
    private MailSimulator $mailSimulator;

    private UserPreference $userPreferenceModel;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session,
        EmailVerificationToken $emailVerificationTokenModel,
        Config $config,
        MailSimulator $mailSimulator,
        UserPreference $userPreferenceModel
    ) {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->emailVerificationTokenModel = $emailVerificationTokenModel;
        $this->config = $config;
        $this->mailSimulator = $mailSimulator;
        $this->userPreferenceModel = $userPreferenceModel;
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
        ];

        $errors = [];

        if ($old['nom_utilisateur'] === '') {
            $errors['nom_utilisateur'] = 'Le nom d’utilisateur est obligatoire.';
        } elseif (mb_strlen($old['nom_utilisateur']) > 100) {
            $errors['nom_utilisateur'] = 'Le nom d’utilisateur ne doit pas dépasser 100 caractères.';
        } elseif (!preg_match('/^[a-zA-Z0-9._-]+$/', $old['nom_utilisateur'])) {
            $errors['nom_utilisateur'] = 'Utilisez uniquement des lettres, chiffres, points, tirets et underscores.';
        }

        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->afficherProfil($errors, [], $old);
            return;
        }

        $userId = $this->utilisateurId();
        $model = new Utilisateur($this->db);

        if (!$model->updateUsername($userId, $old['nom_utilisateur'])) {
            $this->app->response()->status(409);
            $this->afficherProfil(
                ['nom_utilisateur' => 'Ce nom d’utilisateur est déjà utilisé.'],
                [],
                $old
            );
            return;
        }

        $this->session->set('user_nom_utilisateur', $old['nom_utilisateur']);

        $this->flash('success', 'Votre nom d’utilisateur a été mis à jour.');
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


    public function changerEmail(): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $data = $this->app->request()->data->getData();
        $nouvelEmail = mb_strtolower(trim((string) ($data['nouvel_email'] ?? '')));

        if (
            $nouvelEmail === ''
            || mb_strlen($nouvelEmail) > 180
            || !filter_var($nouvelEmail, FILTER_VALIDATE_EMAIL)
        ) {
            $this->flash('error', 'Veuillez saisir une adresse e-mail valide.');
            $this->app->redirect('/profil');
            return;
        }

        $userId = $this->utilisateurId();
        $utilisateurModel = new Utilisateur($this->db);
        $utilisateur = $utilisateurModel->findById($userId);

        if ($utilisateur === null) {
            $this->app->halt(404, 'Utilisateur introuvable.');
            return;
        }

        if ($nouvelEmail === mb_strtolower($utilisateur['courriel'])) {
            $this->flash('error', 'Cette adresse est déjà votre adresse actuelle.');
            $this->app->redirect('/profil');
            return;
        }

        if ($utilisateurModel->courrielExistePourAutreUtilisateur($nouvelEmail, $userId)) {
            $this->flash('error', 'Cette adresse e-mail est déjà utilisée.');
            $this->app->redirect('/profil');
            return;
        }

        $emailHash = hash('sha256', $nouvelEmail);

        $this->emailVerificationTokenModel->nettoyerAnciennesDemandes();

        if ($this->emailVerificationTokenModel->compterDemandes($emailHash) >= 3) {
            $this->flash('error', 'Trop de demandes. Réessayez dans 15 minutes.');
            $this->app->redirect('/profil');
            return;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiration = date('Y-m-d H:i:s', time() + 1800);

        $this->emailVerificationTokenModel->invaliderAnciensTokens($userId, 'change');

        if (!$utilisateurModel->definirEmailEnAttente($userId, $nouvelEmail)) {
            $this->flash('error', 'Impossible d’enregistrer cette demande.');
            $this->app->redirect('/profil');
            return;
        }

        $this->emailVerificationTokenModel->creer(
            $userId,
            $tokenHash,
            $expiration,
            'change'
        );

        $this->emailVerificationTokenModel->enregistrerDemande($emailHash);

        $lien = $this->config->baseUrl() . 'verifier-email?token=' . urlencode($token);

        $this->mailSimulator->envoyerLien('Lien de changement d’adresse e-mail', $lien);

        $this->flash(
            'success',
            'Un lien de confirmation a été généré. Consultez la console du serveur pour le récupérer.'
        );

        $this->app->redirect('/profil');
    }



    public function modifierPreferences(): void
{
    if (!$this->csrfValide()) {
        $this->app->halt(403, 'Jeton CSRF invalide.');
        return;
    }

    $langue = (string) ($this->app->request()->data['langue'] ?? '');
    $notificationsActivees = isset(
        $this->app->request()->data->notifications_activees
    );

    $this->userPreferenceModel->obtenirOuCreer($this->utilisateurId());

    $succes = $this->userPreferenceModel->mettreAJour(
        $this->utilisateurId(),
        $langue,
        $notificationsActivees
    );

    if (!$succes) {
        $this->flash('error', 'Impossible d’enregistrer vos préférences.');
        $this->app->redirect('/profil');
        return;
    }

    $this->flash('success', 'Vos préférences ont été enregistrées.');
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

        $preferences = $this->userPreferenceModel->obtenirOuCreer(
            $this->utilisateurId()
        );

        $this->app->render('profil/index', [
            'utilisateur' => $user,
            'preferences' => $preferences,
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
