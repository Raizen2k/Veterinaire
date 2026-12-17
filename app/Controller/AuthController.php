<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use App\Model\Utilisateur;
use App\Security\InternalRedirect;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use App\Model\PasswordResetToken;
use App\Utils\Config;
use App\Utils\MailSimulator;
use App\Model\EmailVerificationToken;

class AuthController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;
    private Utilisateur $utilisateurModel;
    private PasswordResetToken $passwordResetTokenModel;
    private Config $config;
    private EmailVerificationToken $emailVerificationTokenModel;
    private MailSimulator $mailSimulator;

    public function __construct(
        Engine $app,
        Session $session,
        Utilisateur $utilisateurModel,
        PasswordResetToken $passwordResetTokenModel,
        Config $config,
        EmailVerificationToken $emailVerificationTokenModel,
        SimplePdo $db,
        MailSimulator $mailSimulator
    ) {
        $this->app = $app;
        $this->session = $session;
        $this->utilisateurModel = $utilisateurModel;
        $this->passwordResetTokenModel = $passwordResetTokenModel;
        $this->config = $config;
        $this->emailVerificationTokenModel = $emailVerificationTokenModel;
        $this->db = $db;
        $this->mailSimulator = $mailSimulator;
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
        if (mb_strlen($identifiant) > 180 || strlen($motDePasse) > 128) {
            $this->app->response()->status(422);
            $this->app->render('auth/login', [
                'identifiant' => mb_substr($identifiant, 0, 180),
                'login_error' => 'Les informations saisies sont trop longues.',
                'csrf_token' => $this->csrfToken(),
            ]);
            return;
        }

        $utilisateur = $this->utilisateurModel->findByIdentifiant($identifiant);

        if ($utilisateur === null || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
            $userId = $utilisateur !== null ? (int) $utilisateur['id'] : null;
            $details = sprintf('identifiant=%s', mb_substr($identifiant, 0, 100));
            (new AuditLog($this->db))->enregistrerAction(
                'connexion_echouee',
                $userId,
                'utilisateur',
                $userId ?? 0,
                $details
            );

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

        $this->flash('success', 'Connexion réussie.');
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

        $this->flash('success', 'Vous êtes déconnecté.');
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
        $errors = [];

        if ($nomUtilisateur === '') {
            $errors['nom_utilisateur'] = 'Le nom d’utilisateur est obligatoire.';
        } elseif (mb_strlen($nomUtilisateur) > 100) {
            $errors['nom_utilisateur'] = 'Le nom d’utilisateur ne doit pas dépasser 100 caractères.';
        } elseif (!preg_match('/^[a-zA-Z0-9._-]+$/', $nomUtilisateur)) {
            $errors['nom_utilisateur'] = 'Utilisez uniquement des lettres, chiffres, points, tirets et underscores.';
        }

        if ($courriel === '') {
            $errors['courriel'] = 'L’adresse e-mail est obligatoire.';
        } elseif (mb_strlen($courriel) > 180) {
            $errors['courriel'] = 'L’adresse e-mail ne doit pas dépasser 180 caractères.';
        } elseif (!filter_var($courriel, FILTER_VALIDATE_EMAIL)) {
            $errors['courriel'] = 'L’adresse e-mail n’est pas valide.';
        }

        if (strlen($motDePasse) < 8) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif (strlen($motDePasse) > 128) {
            $errors['mot_de_passe'] = 'Le mot de passe ne doit pas dépasser 128 caractères.';
        }

        if (!in_array($roleId, [1, 2, 3], true)) {
            $errors['role_id'] = 'Choisissez un rôle valide.';
        }

        if ($errors !== []) {
            $this->app->response()->status(422);
            $this->app->render('auth/creer-compte', [
                'csrf_token' => $this->csrfToken(),
                'old' => [
                    'nom_utilisateur' => $nomUtilisateur,
                    'courriel' => $courriel,
                    'role_id' => is_int($roleId) ? (string) $roleId : '',
                ],
                'errors' => $errors,
                'returnQuery' => $this->returnQuery(),
            ]);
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
            'csrf_token' => $this->csrfToken(),
            'returnQuery' => $this->returnQuery(),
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
            $this->app->redirect($this->urlWithCurrentQuery('/utilisateurs/nouveau'));
            return;
        }

        $utilisateurId = $this->utilisateurModel->creer(
            $compte['nom_utilisateur'],
            $compte['courriel'],
            $compte['mot_de_passe'],
            $compte['role_id']
        );

        if ($utilisateurId === false) {
            $this->app->response()->status(409);
            $this->app->render('auth/creer-compte', [
                'csrf_token' => $this->csrfToken(),
                'old' => [
                    'nom_utilisateur' => (string) ($compte['nom_utilisateur'] ?? ''),
                    'courriel' => (string) ($compte['courriel'] ?? ''),
                    'role_id' => (string) ($compte['role_id'] ?? ''),
                ],
                'errors' => [
                    'nom_utilisateur' => 'Ce nom d’utilisateur ou cette adresse e-mail existe déjà.',
                ],
                'returnQuery' => $this->returnQuery(),
            ]);
            return;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiration = date('Y-m-d H:i:s', time() + 1800);

        $this->emailVerificationTokenModel->creer(
            $utilisateurId,
            $tokenHash,
            $expiration
        );

        $lien = $this->config->baseUrl()
            . 'verifier-email?token=' . urlencode($token);

        $this->mailSimulator->envoyerLien('Lien de vérification e-mail', $lien);
        $this->session->delete('compte_en_attente');
        $this->flash('success', 'Le compte utilisateur a été créé.');
        $this->app->redirect($this->urlWithCurrentQuery('/utilisateurs'));
    }
    public function afficherFormulaireCreation(): void
    {
        $this->app->render('auth/creer-compte', [
            'csrf_token' => $this->csrfToken(),
            'old' => [
                'nom_utilisateur' => '',
                'courriel' => '',
                'role_id' => '',
            ],
            'errors' => [],
            'returnQuery' => $this->returnQuery(),
        ]);
    }

    private function flash(string $type, string $message): void
    {
        $this->session->set('global_flash', ['type' => $type, 'message' => $message]);
    }

    private function returnQuery(): string
    {
        return http_build_query($this->app->request()->query->getData());
    }

    private function urlWithCurrentQuery(string $path): string
    {
        $query = $this->returnQuery();
        return $path . ($query !== '' ? '?' . $query : '');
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


    public function verifierEmail(): void
    {
        $query = $this->app->request()->query->getData();
        $token = (string) ($query['token'] ?? '');

        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $this->app->halt(400, 'Lien de vérification invalide.');
            return;
        }

        $tokenEnregistre = $this->emailVerificationTokenModel->trouverValide(
            hash('sha256', $token)
        );

        if ($tokenEnregistre === null) {
            $this->app->halt(400, 'Ce lien est invalide ou a expiré.');
            return;
        }

        $utilisateurId = (int) $tokenEnregistre['utilisateur_id'];
        $purpose = $tokenEnregistre['purpose'];

        if ($purpose === 'change') {

            if (!$this->utilisateurModel->confirmerNouvelEmail($utilisateurId)) {
                $this->app->halt(400, 'Impossible de confirmer cette nouvelle adresse e-mail.');
                return;
            }

            $message = 'Votre nouvelle adresse e-mail a été confirmée avec succès.';
        } elseif ($purpose === 'registration') {
            $this->utilisateurModel->marquerEmailCommeVerifie($utilisateurId);

            $message = 'Votre adresse e-mail a été vérifiée avec succès.';
        } else {
            $this->app->halt(400, 'Type de vérification invalide.');
            return;
        }

        $this->emailVerificationTokenModel->marquerCommeUtilise(
            (int) $tokenEnregistre['id']
        );

        $this->flash('success', $message);

        $this->app->redirect($purpose === 'change' ? '/profil' : '/login');
    }

    public function afficherFormulaireReinitialisation(): void
    {
        $this->app->render('auth/demander-reinitialisation', [
            'csrf_token' => $this->csrfToken()
        ]);
    }


    public function demanderReinitialisation(): void
    {
        $request = $this->app->request();

        $tokenRecu = $request->data['csrf_token'] ?? null;

        if (!$this->validCsrfToken($tokenRecu)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $courriel = strtolower(trim((string) ($request->data['courriel'] ?? '')));

        $message = 'Si un compte correspond à cette adresse, vous recevrez un lien de réinitialisation.';

        if (filter_var($courriel, FILTER_VALIDATE_EMAIL) && strlen($courriel) <= 180) {

            $emailHash = hash('sha256', $courriel);

            $this->passwordResetTokenModel->nettoyerAnciennesDemandes();

            $nombreDemandes = $this->passwordResetTokenModel->compterDemandes($emailHash);

            if ($nombreDemandes < 3) {

                $this->passwordResetTokenModel->enregistrerDemande($emailHash);

                $utilisateur = $this->utilisateurModel->findByCourriel($courriel);

                if ($utilisateur !== null) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);
                    $expiration = date('Y-m-d H:i:s', time() + 1800);

                    $this->passwordResetTokenModel->creer(
                        (int) $utilisateur['id'],
                        $tokenHash,
                        $expiration
                    );

                    $lien = $this->config->baseUrl()
                        . 'reinitialiser-mot-de-passe?token=' . urlencode($token);

                    $this->mailSimulator->envoyerLien('Lien de réinitialisation', $lien);
                }
            }
        }

        $this->app->render('auth/demander-reinitialisation', [
            'message' => $message,
            'csrf_token' => $this->csrfToken()
        ]);
    }

    public function afficherFormulaireNouveauMotDePasse(): void
    {
        $query = $this->app->request()->query->getData();
        $token = (string) ($query['token'] ?? '');

        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $this->app->render('auth/reinitialiser-mot-de-passe', [
                'message' => 'Ce lien est invalide ou a expiré.',
                'token' => null,
                'csrf_token' => $this->csrfToken()
            ]);
            return;
        }

        $tokenEnregistre = $this->passwordResetTokenModel->trouverValide(
            hash('sha256', $token)
        );

        if ($tokenEnregistre === null) {
            $this->app->render('auth/reinitialiser-mot-de-passe', [
                'message' => 'Ce lien est invalide ou a expiré.',
                'token' => null,
                'csrf_token' => $this->csrfToken()
            ]);
            return;
        }

        $this->app->render('auth/reinitialiser-mot-de-passe', [
            'token' => $token,
            'csrf_token' => $this->csrfToken()
        ]);
    }

    public function reinitialiserMotDePasse(): void
    {
        $request = $this->app->request();

        if (!$this->validCsrfToken($request->data['csrf_token'] ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $token = (string) ($request->data['token'] ?? '');
        $motDePasse = (string) ($request->data['mot_de_passe'] ?? '');
        $confirmation = (string) ($request->data['confirmation'] ?? '');

        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $this->app->halt(400, 'Lien de réinitialisation invalide.');
            return;
        }

        if (strlen($motDePasse) < 8 || strlen($motDePasse) > 128) {
            $this->afficherErreurReinitialisation(
                $token,
                'Le mot de passe doit contenir entre 8 et 128 caractères.'
            );
            return;
        }

        if ($motDePasse !== $confirmation) {
            $this->afficherErreurReinitialisation(
                $token,
                'Les deux mots de passe ne correspondent pas.'
            );
            return;
        }

        $tokenEnregistre = $this->passwordResetTokenModel->trouverValide(
            hash('sha256', $token)
        );

        if ($tokenEnregistre === null) {
            $this->app->render('auth/reinitialiser-mot-de-passe', [
                'message' => 'Ce lien est invalide ou a expiré.',
                'token' => null,
                'csrf_token' => $this->csrfToken()
            ]);
            return;
        }

        $motDePasseHash = password_hash($motDePasse, PASSWORD_DEFAULT);

        $this->utilisateurModel->modifierMotDePasse(
            (int) $tokenEnregistre['utilisateur_id'],
            $motDePasseHash
        );

        $this->passwordResetTokenModel->marquerCommeUtilise(
            (int) $tokenEnregistre['id']
        );

        $this->flash('success', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');
        $this->app->redirect('/login');
    }
    private function afficherErreurReinitialisation(string $token, string $message): void
    {
        $this->app->render('auth/reinitialiser-mot-de-passe', [
            'message' => $message,
            'token' => $token,
            'csrf_token' => $this->csrfToken()
        ]);
    }

    public function renvoyerVerificationEmail(): void
    {
        $request = $this->app->request();

        if (!$this->validCsrfToken($request->data['csrf_token'] ?? null)) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $courriel = strtolower(trim((string) ($request->data['courriel'] ?? '')));

        $message = 'Si cette adresse correspond à un compte non vérifié, un nouveau lien sera généré.';

        if (filter_var($courriel, FILTER_VALIDATE_EMAIL) && strlen($courriel) <= 180) {
            $emailHash = hash('sha256', $courriel);

            $this->emailVerificationTokenModel->nettoyerAnciennesDemandes();

            if ($this->emailVerificationTokenModel->compterDemandes($emailHash) < 3) {
                $this->emailVerificationTokenModel->enregistrerDemande($emailHash);

                $utilisateur = $this->utilisateurModel->findByCourriel($courriel);

                if ($utilisateur !== null && $utilisateur['email_verified_at'] === null) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);
                    $expiration = date('Y-m-d H:i:s', time() + 1800);

                    $this->emailVerificationTokenModel->creer(
                        (int) $utilisateur['id'],
                        $tokenHash,
                        $expiration
                    );

                    $lien = $this->config->baseUrl()
                        . 'verifier-email?token=' . urlencode($token);

                    $this->mailSimulator->envoyerLien('Lien de vérification e-mail', $lien);
                }
            }
        }

        $this->app->render('auth/renvoyer-verification-email', [
            'message' => $message,
            'csrf_token' => $this->csrfToken()
        ]);
    }
    public function afficherFormulaireRenvoiVerification(): void
    {
        $this->app->render('auth/renvoyer-verification-email', [
            'csrf_token' => $this->csrfToken()
        ]);
    }
    public function afficherVerificationRequise(): void
    {
        $this->app->render('auth/verification-email-requise', [
            'csrf_token' => $this->csrfToken()
        ]);
    }
}
