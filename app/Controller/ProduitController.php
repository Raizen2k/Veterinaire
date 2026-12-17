<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use App\Model\Categorie;
use App\Model\Produit;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ProduitController
{
    private const PRODUITS_PAR_PAGE = 10;

    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function listeProduits(): void
    {
        $produitModel = new Produit($this->db);
        $query = $this->app->request()->query->getData();
        $search = mb_substr(trim((string) ($query['search'] ?? '')), 0, 100);

        $sortAllowed = ['nom', 'categorie_nom', 'type', 'prix_unitaire', 'quantite_stock', 'actif'];
        $sortParam = (string) ($query['sort'] ?? 'nom');
        $sort = in_array($sortParam, $sortAllowed, true) ? $sortParam : 'nom';
        $dir = strtolower((string) ($query['dir'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $statutParam = (string) ($query['statut'] ?? '');
        $statut = in_array($statutParam, ['actif', 'inactif'], true) ? $statutParam : null;
        $stock = (string) ($query['stock'] ?? '') === 'bas' ? 'bas' : null;

        $categorieId = filter_var(
            $query['categorie'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $categorieId = is_int($categorieId) ? $categorieId : null;

        $filters = [
            'search' => $search,
            'statut' => $statut,
            'categorie_id' => $categorieId,
            'stock' => $stock,
            'sort' => $sort,
            'dir' => $dir,
        ];

        $totalProduits = $produitModel->countProduitsFiltres($filters);
        $totalPages = max(1, (int) ceil($totalProduits / self::PRODUITS_PAR_PAGE));

        $requestedPage = $query['page'] ?? 1;
        $page = filter_var(
            $requestedPage,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $currentPage = max(1, min(is_int($page) ? $page : 1, $totalPages));
        $offset = ($currentPage - 1) * self::PRODUITS_PAR_PAGE;
        $produits = $produitModel->searchProduits($filters, self::PRODUITS_PAR_PAGE, $offset);

        $queryParams = [
            'search' => $search,
            'statut' => $statut,
            'categorie' => $categorieId,
            'stock' => $stock,
        ];
        $queryString = http_build_query(array_filter(
            $queryParams,
            static fn ($value) => $value !== null && $value !== ''
        ));

        $this->app->render('produits/liste', [
            'produits' => $produits,
            'totalProduits' => $totalProduits,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'previousPage' => $currentPage - 1,
            'nextPage' => $currentPage + 1,
            'search' => $search,
            'statut' => $statut,
            'categorieId' => $categorieId,
            'stock' => $stock,
            'categories' => (new Categorie($this->db))->getAllCategories(),
            'sort' => $sort,
            'dir' => $dir,
            'queryString' => $queryString,
            'returnQuery' => http_build_query([
                'search' => $search,
                'statut' => $statut,
                'categorie' => $categorieId,
                'stock' => $stock,
                'sort' => $sort,
                'dir' => strtolower($dir),
                'page' => $currentPage,
            ]),
            'global_flash' => $this->session->get('global_flash'),
            'flash' => $this->prendreFlash(),
            'error' => $this->prendreErreur(),
        ]);
    }

    public function detailProduit(string $id): void
    {
        $produitModel = new Produit($this->db);
        $produit = $produitModel->getProduitByIdAvecCategorie((int) $id);

        if (!$produit) {
            $this->app->notFound();
            return;
        }

        $this->app->render('produits/detail', [
            'produit' => $produit,
            'flash' => $this->prendreFlash(),
            'returnQuery' => $this->validatedReturnQuery(),
            'error' => $this->prendreErreur(),
            'global_flash' => $this->session->get('global_flash'),
        ]);
    }

    public function newForm(): void
    {
        $returnQuery = $this->validatedReturnQuery();
        $categories = (new Categorie($this->db))->getAllCategories();

        $this->app->render('produits/nouveau', [
            'categories' => $categories,
            'errors' => [],
            'csrf_token' => $this->session->get('csrf_token'),
            'old' => [
                'nom' => '',
                'categorie_id' => '',
                'type' => 'produit',
                'prix_unitaire' => '',
                'quantite_stock' => '0',
                'actif' => '1',
                'description' => '',
            ],
            'returnQuery' => $returnQuery,
        ]);
    }

    public function createProduit(): void
    {
        $request = $this->app->request();
        $returnQuery = $this->validatedReturnQuery();
        $rawData = [
            'nom' => (string) ($request->data->nom ?? ''),
            'categorie_id' => (string) ($request->data->categorie_id ?? ''),
            'type' => (string) ($request->data->type ?? 'produit'),
            'prix_unitaire' => (string) ($request->data->prix_unitaire ?? ''),
            'quantite_stock' => (string) ($request->data->quantite_stock ?? '0'),
            'actif' => isset($request->data->actif) ? (string) $request->data->actif : '0',
            'description' => (string) ($request->data->description ?? ''),
        ];

        $validation = $this->validateProduitData($rawData);
        if ($validation['errors'] !== []) {
            $this->app->response()->status(422);
            $this->app->render('produits/nouveau', [
                'categories' => (new Categorie($this->db))->getAllCategories(),
                'errors' => $validation['errors'],
                'old' => $rawData,
                'csrf_token' => $this->session->get('csrf_token'),
                'returnQuery' => $returnQuery,
            ]);
            return;
        }

        $id = (new Produit($this->db))->createProduit($validation['data']);
        $this->flash('success', 'Le produit a été créé.');
        $this->app->redirect($this->urlWithCurrentQuery('/produits/' . $id));
    }

    public function editForm(string $id): void
    {
        $returnQuery = $this->validatedReturnQuery();
        $produit = (new Produit($this->db))->getProduitById((int) $id);
        if ($produit === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404');
            return;
        }

        $this->app->render('produits/modifier', [
            'produit' => $produit,
            'categories' => (new Categorie($this->db))->getAllCategories(),
            'errors' => [],
            'old' => [
                'nom' => $produit->nom,
                'categorie_id' => $produit->categorie_id !== null ? (string) $produit->categorie_id : '',
                'type' => $produit->type,
                'prix_unitaire' => (string) $produit->prix_unitaire,
                'quantite_stock' => (string) $produit->quantite_stock,
                'actif' => (string) $produit->actif,
                'description' => $produit->description ?? '',
            ],
            'csrf_token' => $this->session->get('csrf_token'),
            'returnQuery' => $returnQuery,
        ]);
    }

    public function updateProduit(string $id): void
    {
        $returnQuery = $this->validatedReturnQuery();
        $produitModel = new Produit($this->db);
        $produit = $produitModel->getProduitById((int) $id);
        if ($produit === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404');
            return;
        }

        $request = $this->app->request();
        $rawData = [
            'nom' => (string) ($request->data->nom ?? ''),
            'categorie_id' => (string) ($request->data->categorie_id ?? ''),
            'type' => (string) ($request->data->type ?? 'produit'),
            'prix_unitaire' => (string) ($request->data->prix_unitaire ?? ''),
            'quantite_stock' => (string) ($request->data->quantite_stock ?? '0'),
            'actif' => isset($request->data->actif) ? (string) $request->data->actif : '0',
            'description' => (string) ($request->data->description ?? ''),
        ];

        $validation = $this->validateProduitData($rawData);
        if ($validation['errors'] !== []) {
            $this->app->response()->status(422);
            $this->app->render('produits/modifier', [
                'produit' => $produit,
                'categories' => (new Categorie($this->db))->getAllCategories(),
                'errors' => $validation['errors'],
                'old' => $rawData,
                'csrf_token' => $this->session->get('csrf_token'),
                'returnQuery' => $returnQuery,
            ]);
            return;
        }

        $produitModel->updateProduit((int) $id, $validation['data']);
        $this->flash('success', 'Le produit a été mis à jour.');
        $this->app->redirect($this->urlWithCurrentQuery('/produits/' . (int) $id));
    }

    public function deleteProduit(string $id): void
    {
        if (!$this->csrfValide()) {
            $this->app->halt(403, 'Jeton CSRF invalide. Rechargez la page et réessayez.');
            return;
        }

        $produitModel = new Produit($this->db);
        $produit = $produitModel->getProduitById((int) $id);
        if ($produit === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404', ['message' => 'Produit introuvable']);
            return;
        }

        if (!$produitModel->softDeleteProduit((int) $id)) {
            $this->erreur('Le produit n’a pas pu être archivé. Rechargez la page et réessayez.');
            $this->app->redirect($this->urlWithCurrentQuery('/produits/' . (int) $id));
            return;
        }
        $userId = $this->session->get('user_id');
        (new AuditLog($this->db))->enregistrerAction(
            'suppression_logique',
            $userId !== null ? (int) $userId : null,
            'produit',
            (int) $id,
            (string) $produit->nom
        );
        $this->flash('success', 'Le produit a été archivé.');
        $this->app->redirect($this->urlWithCurrentQuery('/produits'));
    }

    public function hardDeleteProduit(string $id): void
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
            $this->erreur('Suppression définitive impossible : ce produit est utilisé dans une ou plusieurs factures. Archivez-le plutôt pour conserver l’historique.');
            $this->app->redirect($this->urlWithCurrentQuery('/produits'));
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
        $this->app->redirect($this->urlWithCurrentQuery('/produits'));
    }

    private function flash(string $type, string $message): void
    {
        $this->session->set('flash_produit', ['type' => $type, 'message' => $message]);
        $this->session->set('global_flash', ['type' => $type, 'message' => $message]);
    }

    private function erreur(string $message): void
    {
        $this->session->set('erreur_produit', $message);
    }

    private function prendreErreur(): ?string
    {
        $message = $this->session->get('erreur_produit');
        $this->session->delete('erreur_produit');
        return is_string($message) ? $message : null;
    }

    /** @return array{type: string, message: string}|null */
    private function prendreFlash(): ?array
    {
        $flash = $this->session->get('flash_produit');
        $this->session->delete('flash_produit');
        return is_array($flash) && isset($flash['type'], $flash['message'])
            ? ['type' => (string) $flash['type'], 'message' => (string) $flash['message']]
            : null;
    }

    private function csrfValide(): bool
    {
        $soumis = $this->app->request()->data['csrf_token'] ?? null;
        $attendu = $this->session->get('csrf_token');

        return is_string($soumis) && is_string($attendu) && hash_equals($attendu, $soumis);
    }

    private function urlWithCurrentQuery(string $path): string
    {
        $query = $this->app->request()->query->getData();
        $search = mb_substr(trim((string) ($query['search'] ?? '')), 0, 100);
        $statut = in_array(($query['statut'] ?? null), ['actif', 'inactif'], true) ? $query['statut'] : null;
        $categorie = filter_var($query['categorie'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $sortParam = (string) ($query['sort'] ?? 'nom');
        $sort = in_array($sortParam, ['nom', 'categorie_nom', 'type', 'prix_unitaire', 'quantite_stock', 'actif'], true)
            ? $sortParam
            : 'nom';
        $dir = strtolower((string) ($query['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $query = array_filter([
            'search' => $search,
            'statut' => $statut,
            'categorie' => is_int($categorie) ? $categorie : null,
            'sort' => $sort,
            'dir' => $dir,
            'page' => is_int($page) ? $page : 1,
        ], static fn ($value) => $value !== null && $value !== '');
        return $path . ($query !== [] ? '?' . http_build_query($query) : '');
    }

    private function validatedReturnQuery(): string
    {
        $query = $this->app->request()->query->getData();
        $status = in_array(($query['statut'] ?? null), ['actif', 'inactif'], true) ? (string) $query['statut'] : '';
        $category = filter_var($query['categorie'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $sortParam = (string) ($query['sort'] ?? 'nom');
        $sort = in_array($sortParam, ['nom', 'categorie_nom', 'type', 'prix_unitaire', 'quantite_stock', 'actif'], true)
            ? $sortParam
            : 'nom';
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return http_build_query(array_filter([
            'search' => mb_substr(trim((string) ($query['search'] ?? '')), 0, 100),
            'statut' => $status,
            'categorie' => is_int($category) ? $category : '',
            'sort' => $sort,
            'dir' => strtolower((string) ($query['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc',
            'page' => is_int($page) ? $page : 1,
        ], static fn ($value) => $value !== ''));
    }

    /**
     * @param array<string, string> $rawData
     * @return array{data: array<string, mixed>, errors: array<string, string>}
     */
    private function validateProduitData(array $rawData): array
    {
        $errors = [];

        $nom = trim($rawData['nom'] ?? '');
        if ($nom === '') {
            $errors['nom'] = 'Le nom du produit est obligatoire.';
        } elseif (mb_strlen($nom) > 150) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 150 caractères.';
        }

        $type = trim($rawData['type'] ?? '');
        if (!in_array($type, ['produit', 'prestation'], true)) {
            $errors['type'] = 'Le type doit être "produit" ou "prestation".';
        }

        $categorieIdRaw = trim($rawData['categorie_id'] ?? '');
        $categorieId = null;
        if ($categorieIdRaw !== '') {
            $parsedCat = filter_var($categorieIdRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!is_int($parsedCat) || (new Categorie($this->db))->getCategorieById($parsedCat) === null) {
                $errors['categorie_id'] = 'La catégorie sélectionnée est invalide.';
            } else {
                $categorieId = $parsedCat;
            }
        }

        $prixRaw = str_replace(',', '.', trim($rawData['prix_unitaire'] ?? ''));
        if ($prixRaw === '' || !is_numeric($prixRaw) || (float) $prixRaw < 0) {
            $errors['prix_unitaire'] = 'Le prix unitaire doit être un nombre positif ou nul.';
        } elseif ((float) $prixRaw > 999999999.99) {
            $errors['prix_unitaire'] = 'Le prix unitaire est trop élevé.';
        }

        $stockRaw = trim($rawData['quantite_stock'] ?? '');
        $stock = filter_var($stockRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if (!is_int($stock)) {
            $errors['quantite_stock'] = 'La quantité en stock doit être un entier positif ou nul.';
        }

        $actif = ($rawData['actif'] ?? '0') === '1' ? 1 : 0;
        $description = trim($rawData['description'] ?? '');
        if (mb_strlen($description) > 2000) {
            $errors['description'] = 'La description ne doit pas dépasser 2 000 caractères.';
        }

        return [
            'errors' => $errors,
            'data' => [
                'nom' => $nom,
                'categorie_id' => $categorieId,
                'type' => $type,
                'prix_unitaire' => is_numeric($prixRaw) ? (float) $prixRaw : 0.0,
                'quantite_stock' => is_int($stock) ? $stock : 0,
                'actif' => $actif,
                'description' => $description !== '' ? $description : null,
            ],
        ];
    }
}
