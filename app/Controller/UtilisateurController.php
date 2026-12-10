<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Utilisateur;
use flight\database\SimplePdo;
use flight\Engine;

class UtilisateurController
{
    private $app;
    private $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function listeUtilisateur(): void
    {
        $utilisateurModel = new Utilisateur($this->db);
        $utilisateurs = $utilisateurModel->findAll();

        $this->app->render('utilisateurs/liste', [
            'utilisateurs' => $utilisateurs,
        ]);
    }


    public function detailUtilisateur($id): void
    {
        $utilisateurModel = new Utilisateur($this->db);
        $utilisateur = $utilisateurModel->findById((int) $id);

        if ($utilisateur === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', [
                'message' => 'Utilisateur introuvable',
            ]);
            return;
        }

        $this->app->render('utilisateurs/detail', [
            'utilisateur' => $utilisateur,
        ]);
    }

}

