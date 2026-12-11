<?php

declare(strict_types=1);

namespace App\Controller;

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
            'categories' => (new Categorie($this->db))->getAllCategories(),
            'sort' => $sort,
            'dir' => $dir,
            'queryString' => $queryString,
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
        ]);
    }

    public function newForm(): void
    {
        $categories = (new Categorie($this->db))->getAllCategories();

        $this->app->render('produits/nouveau', [
            'categories' => $categories,
            'errors' => [],
            'old' => [
                'nom' => '',
                'categorie_id' => '',
                'type' => 'produit',
                'prix_unitaire' => '',
                'quantite_stock' => '0',
                'actif' => '1',
                'description' => '',
            ],
        ]);
    }

    public function createProduit(): void
    {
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
            $this->app->render('produits/nouveau', [
                'categories' => (new Categorie($this->db))->getAllCategories(),
                'errors' => $validation['errors'],
                'old' => $rawData,
            ]);
            return;
        }

        $id = (new Produit($this->db))->createProduit($validation['data']);
        $this->app->redirect('/produits/' . $id);
    }

    public function editForm(string $id): void
    {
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
        ]);
    }

    public function updateProduit(string $id): void
    {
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
            ]);
            return;
        }

        $produitModel->updateProduit((int) $id, $validation['data']);
        $this->app->redirect('/produits/' . (int) $id);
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
            $this->app->response()->status(409);
            $this->app->render('produits/detail', [
                'produit' => $produit,
                'error' => 'Le produit n’a pas pu être archivé. Rechargez la page et réessayez.',
            ]);
            return;
        }

        $this->app->redirect('/produits');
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
            $this->app->response()->status(409);
            $this->app->render('produits/detail', [
                'produit' => $produit,
                'error' => 'Suppression définitive impossible : ce produit est utilisé dans une ou plusieurs factures. Archivez-le plutôt pour conserver l’historique.',
            ]);
            return;
        }

        $this->app->redirect('/produits');
    }

    private function csrfValide(): bool
    {
        $soumis = $this->app->request()->data['csrf_token'] ?? null;
        $attendu = $this->session->get('csrf_token');

        return is_string($soumis) && is_string($attendu) && hash_equals($attendu, $soumis);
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
