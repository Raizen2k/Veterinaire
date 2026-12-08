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
        echo "Connexion réussie pour l'utilisateur : " . $utilisateur['nom_utilisateur'];
    }
}