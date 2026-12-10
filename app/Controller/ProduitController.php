<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Produit;
use flight\database\SimplePdo;
use flight\Engine;

class ProduitController
{
    private const PRODUITS_PAR_PAGE = 10;

    private Engine $app;
    private SimplePdo $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function listeProduits(): void
    {
        $produitModel = new Produit($this->db);
        $totalProduits = $produitModel->countProduits();
        $totalPages = max(1, (int) ceil($totalProduits / self::PRODUITS_PAR_PAGE));

        $requestedPage = $this->app->request()->query->page ?? 1;
        $page = filter_var(
            $requestedPage,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $currentPage = max(1, min(is_int($page) ? $page : 1, $totalPages));
        $offset = ($currentPage - 1) * self::PRODUITS_PAR_PAGE;
        $produits = $produitModel->getProduitsAvecCategorie(self::PRODUITS_PAR_PAGE, $offset);

        $this->app->render('produits/liste', [
            'produits' => $produits,
            'totalProduits' => $totalProduits,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'previousPage' => $currentPage - 1,
            'nextPage' => $currentPage + 1,
        ]);
    }
}
