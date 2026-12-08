<?php 

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use flight\Engine;
use flight\Session;

class AuthController{
    private Engine $app;
    private Session $session;
    private Utilisateur $utilisateurModel;

    public function __construct(Engine $app, Session $session, Utilisateur $utilisateurModel)
    {
        $this->app = $app;
        $this->session = $session;
        $this->utilisateurModel = $utilisateurModel;
    }

    public function afficherFormulaire(): void{
        $this->app->render('auth/login');
    }

    public function seConnecter(): void{
        $identifiant = $this->app->request()->data->identifiant;
        $motDePasse = $this->app->request()->data->mot_de_passe;

        $utilisateur = $this->utilisateurModel->findByIdentifiant($identifiant);

        if($utilisateur === null || !password_verify($motDePasse, $utilisateur['mot_de_passe'])){
            $this->app->halt(401, 'Identifiant ou mot de passe incorrect.');
            return;
        }
        // Regenerer l'identifiant de session
        $this->session->regenerate(true);

        //Enregistrer les info de l'user
        $this->session->set('user_id', $utilisateur['id']);
        $this->session->set('user_role', $utilisateur['role']);
        $this->session->set('user_nom_utilisateur', $utilisateur['nom_utilisateur']);

        echo 'Connexion reussi . Bienvenue depuis la session '. $this->session->get('user_nom_utilisateur') . ' avec le role ' . $this->session->get('user_role');

        var_dump($this->session->getAll());
    }

    public function seDeconnecter(): void
{
    $this->session->clear();

    $this->session->regenerate(true);

    $this->app->redirect('/login');
}
}