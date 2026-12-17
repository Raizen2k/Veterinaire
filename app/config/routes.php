<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\ClientController;
use App\Controller\ProduitController;
use App\Controller\FactureController;
use App\Controller\AuditLogController;
use App\Controller\AuthController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;
use App\Controller\UtilisateurController;
use App\Controller\ProfilController;

/** @var \flight\Session $session */
$router->group('', function (Router $router) use ($config, $app, $session) {

    // Pages publiques
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/mot-de-passe-oublie', [AuthController::class, 'afficherFormulaireReinitialisation']);
    $router->post('/mot-de-passe-oublie', [AuthController::class, 'demanderReinitialisation']);
    $router->get('/reinitialiser-mot-de-passe', [AuthController::class, 'afficherFormulaireNouveauMotDePasse']);
    $router->post('/reinitialiser-mot-de-passe', [AuthController::class, 'reinitialiserMotDePasse']);
    $router->get('/verifier-email', [AuthController::class, 'verifierEmail']);
    $router->get('/verification-email-requise', [AuthController::class, 'afficherVerificationRequise']);
    $router->post('/renvoyer-verification-email', [AuthController::class, 'renvoyerVerificationEmail']);
    $router->get('/renvoyer-verification-email', [AuthController::class, 'afficherFormulaireRenvoiVerification']);

    // Authentification
    $router->get('/login', [AuthController::class, 'afficherFormulaire']);
    $router->post('/login', [AuthController::class, 'seConnecter']);
    $router->post('/logout', [AuthController::class, 'seDeconnecter']);

    if (DatabaseFactory::isEnabled($config)) {

        // Clients : utilisateurs authentifiés (les trois rôles métier)
        $router->group('/clients', function (Router $router) use ($app, $session) {
            $adminOnly = [static function () use ($app, $session): void {
                (new RoleMiddleware($app, $session, 'administrateur'))->before([]);
            }];

            $router->get('', [ClientController::class, 'listeClient']);
            $router->get('/nouveau', [ClientController::class, 'createForm']);
            $router->post('/nouveau', [ClientController::class, 'storeClient']);

            $router->get('/@id:[0-9]+', [ClientController::class, 'detailClient']);

            $router->get('/@id:[0-9]+/modifier', [ClientController::class, 'editForm']);
            $router->post('/@id:[0-9]+/modifier', [ClientController::class, 'updateClient']);

            $router->post('/@id:[0-9]+/supprimer', [ClientController::class, 'deleteClient']);
            $router->post('/@id:[0-9]+/supprimer-definitivement', [ClientController::class, 'hardDeleteClient'])
                ->addMiddleware($adminOnly);

        }, [AuthMiddleware::class]);

        // Catalogue des produits et prestations : lecture pour tous, écriture pour le gestionnaire
        $router->group('/produits', function (Router $router) use ($app, $session) {
            $router->get('', [ProduitController::class, 'listeProduits']);
            $router->get('/@id:[0-9]+', [ProduitController::class, 'detailProduit']);

            $adminOnly = [static function () use ($app, $session): void {
                (new RoleMiddleware($app, $session, 'administrateur'))->before([]);
            }];
            $router->get('/nouveau', [ProduitController::class, 'newForm'])->addMiddleware($adminOnly);
            $router->post('/nouveau', [ProduitController::class, 'createProduit'])->addMiddleware($adminOnly);
            $router->get('/@id:[0-9]+/modifier', [ProduitController::class, 'editForm'])->addMiddleware($adminOnly);
            $router->post('/@id:[0-9]+/modifier', [ProduitController::class, 'updateProduit'])->addMiddleware($adminOnly);
            $router->post('/@id:[0-9]+/supprimer', [ProduitController::class, 'deleteProduit'])->addMiddleware($adminOnly);
            $router->post('/@id:[0-9]+/supprimer-definitivement', [ProduitController::class, 'hardDeleteProduit'])
                ->addMiddleware($adminOnly);
        }, [AuthMiddleware::class]);

        // Factures (commandes) : tout utilisateur connecté ; chacun ne voit et ne modifie que les siennes,
        // les contrôles de propriété et de rôle sont faits dans FactureController.
        $router->group('/factures', function (Router $router) {
            $router->get('', [FactureController::class, 'liste']);
            $router->get('/nouveau', [FactureController::class, 'nouveauForm']);
            $router->post('/nouveau', [FactureController::class, 'creer']);
            $router->get('/@id:[0-9]+', [FactureController::class, 'detail']);

            $router->post('/@id:[0-9]+/lignes', [FactureController::class, 'ajouterLigne']);
            $router->post('/@id:[0-9]+/lignes/@ligneId:[0-9]+/modifier', [FactureController::class, 'modifierLigne']);
            $router->post('/@id:[0-9]+/lignes/@ligneId:[0-9]+/supprimer', [FactureController::class, 'supprimerLigne']);

            $router->post('/@id:[0-9]+/confirmer', [FactureController::class, 'confirmer']);
            $router->post('/@id:[0-9]+/payer', [FactureController::class, 'payer']);
            // Réservé à l'administrateur : le contrôle est dans FactureController::annuler (page 403 complète)
            $router->post('/@id:[0-9]+/annuler', [FactureController::class, 'annuler']);
        }, [AuthMiddleware::class]);

        // Journal d'audit : administrateur uniquement
        $router->group('/admin', function (Router $router) {
            $router->get('/journal', [AuditLogController::class, 'index']);
        }, [
            AuthMiddleware::class,
            new RoleMiddleware($app, $session, 'administrateur'),
        ]);

        // Gestion des utilisateurs : administrateur uniquement
        // Journal d'audit : administrateur uniquement
        $router->group('/admin', function (Router $router) {
            $router->get('/journal', [AuditLogController::class, 'index']);
        }, [
            AuthMiddleware::class,
            new RoleMiddleware($app, $session, 'administrateur'),
        ]);

        // Gestion des utilisateurs : administrateur uniquement
        $router->group('/utilisateurs', function (Router $router) {

            $router->get('', [UtilisateurController::class, 'listeUtilisateur']);
            $router->get('/@id:[0-9]+', [UtilisateurController::class, 'detailUtilisateur']);
            $router->post('/@id:[0-9]+/role', [UtilisateurController::class, 'changerRole']);

            $router->get('/nouveau', [AuthController::class, 'afficherFormulaireCreation']);
            $router->post('/nouveau', [AuthController::class, 'creerCompte']);
            $router->post('/confirmer', [AuthController::class, 'confirmerCreation']);

        }, [
            AuthMiddleware::class,
            static function () use ($app, $session): void {
                (new RoleMiddleware($app, $session, 'administrateur'))->before([]);
            }
        ]);

        $router->group('/profil', function (Router $router) {
            $router->get('', [ProfilController::class, 'index']);
            $router->post('/modifier', [ProfilController::class, 'modifier']);
            $router->post('/mot-de-passe', [ProfilController::class, 'changerMotDePasse']);
            $router->post('/changer-email', [ProfilController::class, 'changerEmail']);
            $router->post('/preferences', [ProfilController::class, 'modifierPreferences']);
        }, [AuthMiddleware::class]);
    }

}, [SecurityHeadersMiddleware::class]);
