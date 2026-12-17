<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use App\Model\Client;
use App\Model\Produit;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class CorbeilleController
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
        $this->app->render('admin/corbeille', [
            'clientsSupprimes' => (new Client($this->db))->getDeletedClients(),
            'produitsSupprimes' => (new Produit($this->db))->getDeletedProduits(),
            'flash' => $this->prendreFlash(),
            'error' => $this->prendreErreur(),
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    public function restaurerClient(string $id): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }

        $clientModel = new Client($this->db);
        $client = $clientModel->getClientById((int) $id, true);
        if ($client === null || $client->deleted_at === null) {
            $this->erreur('Client introuvable ou déjà actif.');
            $this->app->redirect('/admin/corbeille');
            return;
        }

        if (!$clientModel->restoreClient((int) $id)) {
            $this->erreur('Impossible de restaurer ce client.');
            $this->app->redirect('/admin/corbeille');
            return;
        }

        $userId = $this->session->get('user_id');
        (new AuditLog($this->db))->enregistrerAction(
            'restauration',
            $userId !== null ? (int) $userId : null,
            'client',
            (int) $id,
            trim((string) $client->prenom . ' ' . (string) $client->nom)
        );
        $this->flash('success', 'Le client a été restauré.');
        $this->app->redirect('/admin/corbeille');
    }

    public function restaurerProduit(string $id): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }

        $produitModel = new Produit($this->db);
        $produit = $produitModel->getProduitById((int) $id, true);
        if ($produit === null || $produit->deleted_at === null) {
            $this->erreur('Produit introuvable ou déjà actif.');
            $this->app->redirect('/admin/corbeille');
            return;
        }

        if (!$produitModel->restoreProduit((int) $id)) {
            $this->erreur('Impossible de restaurer ce produit.');
            $this->app->redirect('/admin/corbeille');
            return;
        }

        $userId = $this->session->get('user_id');
        (new AuditLog($this->db))->enregistrerAction(
            'restauration',
            $userId !== null ? (int) $userId : null,
            'produit',
            (int) $id,
            (string) $produit->nom
        );
        $this->flash('success', 'Le produit a été restauré.');
        $this->app->redirect('/admin/corbeille');
    }

    public function supprimerDefinitivementClient(string $id): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }

        $clientModel = new Client($this->db);
        $client = $clientModel->getClientById((int) $id, true);
        if ($client === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Client introuvable']);
            return;
        }

        try {
            $deleted = $clientModel->hardDeleteClient((int) $id);
        } catch (\PDOException $exception) {
            $deleted = false;
        }

        if (!$deleted) {
            $this->erreur('Suppression définitive impossible : ce client possède des animaux ou des factures.');
            $this->app->redirect('/admin/corbeille');
            return;
        }

        $userId = $this->session->get('user_id');
        (new AuditLog($this->db))->enregistrerAction(
            'suppression_definitive',
            $userId !== null ? (int) $userId : null,
            'client',
            (int) $id,
            trim((string) $client->prenom . ' ' . (string) $client->nom)
        );
        $this->flash('success', 'Le client a été supprimé définitivement.');
        $this->app->redirect('/admin/corbeille');
    }

    public function supprimerDefinitivementProduit(string $id): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }

        $produitModel = new Produit($this->db);
        $produit = $produitModel->getProduitById((int) $id, true);
        if ($produit === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Produit introuvable']);
            return;
        }

        try {
            $deleted = $produitModel->hardDeleteProduit((int) $id);
        } catch (\PDOException $exception) {
            $deleted = false;
        }

        if (!$deleted) {
            $this->erreur('Suppression définitive impossible : ce produit est utilisé dans une ou plusieurs factures.');
            $this->app->redirect('/admin/corbeille');
            return;
        }

        $userId = $this->session->get('user_id');
        (new AuditLog($this->db))->enregistrerAction(
            'suppression_definitive',
            $userId !== null ? (int) $userId : null,
            'produit',
            (int) $id,
            (string) $produit->nom
        );
        $this->flash('success', 'Le produit a été supprimé définitivement.');
        $this->app->redirect('/admin/corbeille');
    }

    private function flash(string $type, string $message): void
    {
        $this->session->set('flash_corbeille', ['type' => $type, 'message' => $message]);
    }

    /**
     * @return array{type: string, message: string}|null
     */
    private function prendreFlash(): ?array
    {
        $flash = $this->session->get('flash_corbeille');
        $this->session->delete('flash_corbeille');

        return is_array($flash) && isset($flash['type'], $flash['message']) ? $flash : null;
    }

    private function erreur(string $message): void
    {
        $this->session->set('error_corbeille', $message);
    }

    private function prendreErreur(): ?string
    {
        $error = $this->session->get('error_corbeille');
        $this->session->delete('error_corbeille');

        return is_string($error) && $error !== '' ? $error : null;
    }

    private function csrfValide(): bool
    {
        $submitted = $this->app->request()->data['csrf_token'] ?? null;
        $expected = $this->session->get('csrf_token');

        return is_string($submitted) && is_string($expected) && $expected !== '' && hash_equals($expected, $submitted);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
        }

        return $token;
    }
}
