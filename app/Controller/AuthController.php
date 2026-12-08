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
}