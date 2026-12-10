<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use App\Security\InternalRedirect;
use flight\Engine;
use flight\Session;
use App\Controller\UtilisateurController;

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
        $this->app->render('auth/login');
    }

    public function seConnecter(): void
    {
        $request = $this->app->request();
        $identifiant = (string) ($request->data['identifiant'] ?? '');
        $motDePasse = (string) ($request->data['mot_de_passe'] ?? '');

        $utilisateur = $this->utilisateurModel->findByIdentifiant($identifiant);

        if ($utilisateur === null || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
            $this->app->response()->status(401);
            $this->app->render('auth/login', [
                'identifiant' => $identifiant,
                'login_error' => 'Identifiant ou mot de passe incorrect.',
            ]);
            return;
        }

        $returnUrl = InternalRedirect::sanitize($this->session->get('auth_return_to')) ?? '/';
        $this->session->delete('auth_return_to');

        // Regenerer l'identifiant de session
        $this->session->regenerate(true);

        //Enregistrer les info de l'user
        $this->session->set('user_id', $utilisateur['id']);
        $this->session->set('user_role', $utilisateur['role']);
        $this->session->set('user_nom_utilisateur', $utilisateur['nom_utilisateur']);

        $this->app->redirect($returnUrl);
    }

    public function seDeconnecter(): void
    {
        $this->session->clear();

        $this->session->regenerate(true);

        $this->app->redirect('/login');
    }

 public function creerCompte(): void
{
    $nomUtilisateur = trim($this->app->request()->data['nom_utilisateur'] ?? '');
    $courriel = trim($this->app->request()->data['courriel'] ?? '');
    $motDePasse = $this->app->request()->data['mot_de_passe'] ?? '';
    $roleId = filter_var(
        $this->app->request()->data['role_id'] ?? null,
        FILTER_VALIDATE_INT
    );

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
        ][$roleId]
    ]);
}
public function confirmerCreation(): void
{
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
    $this->app->render('auth/creer-compte');
}

}