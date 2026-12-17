<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property int|null $categorie_id
 * @property string $nom
 * @property string $type
 * @property string|null $description
 * @property float $prix_unitaire
 * @property int $quantite_stock
 * @property int $actif
 * @property string|null $categorie_nom
 * @property string|null $deleted_at
 * @method self order(string $field, ...$fields)
 */
class Produit extends ActiveRecord
{
    public const SEUIL_STOCK_BAS = 5;

    /**
     * @param mixed $databaseConnection PDO or SimplePdo-compatible connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'produit');
    }

    /**
     * @return array<int, Produit>
     */
    public function getAllProduits(): array
    {
        $produit = new self($this->getDatabaseConnection());
        $rows = $produit->query(
            'SELECT p.*, c.nom AS categorie_nom
             FROM produit p
             LEFT JOIN categorie c ON p.categorie_id = c.id
             WHERE p.deleted_at IS NULL
             ORDER BY p.nom ASC'
        );

        return is_array($rows) ? self::onlyProduits($rows) : [];
    }

    /**
     * Produits et prestations proposables sur une facture (actif = 1).
     *
     * @return array<int, Produit>
     */
    public function getProduitsActifs(): array
    {
        $produit = new self($this->getDatabaseConnection());
        $rows = $produit->query(
            'SELECT p.*, c.nom AS categorie_nom
             FROM produit p
             LEFT JOIN categorie c ON p.categorie_id = c.id
             WHERE p.actif = 1 AND p.deleted_at IS NULL
             ORDER BY p.nom ASC'
        );

        return is_array($rows) ? self::onlyProduits($rows) : [];
    }

    public function getProduitById(int $id, bool $includeDeleted = false): ?self
    {
        $sql = 'SELECT * FROM produit WHERE id = :id';
        if (!$includeDeleted) {
            $sql .= ' AND deleted_at IS NULL';
        }
        $rows = $this->query($sql, ['id' => $id]);

        if (!is_array($rows) || $rows === [] || !$rows[0] instanceof self) {
            return null;
        }

        return $rows[0];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createProduit(array $data): int
    {
        $produit = new self($this->getDatabaseConnection());
        $produit->copyProduitFields($data);
        $produit->insert();

        return (int) $produit->id;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateProduit(int $id, array $data): bool
    {
        $produit = $this->getProduitById($id);
        if ($produit === null) {
            return false;
        }

        $produit->copyProduitFields($data);
        $produit->save();

        return true;
    }

    public function softDeleteProduit(int $id): bool
    {
        $produit = $this->getProduitById($id);
        if ($produit === null) {
            return false;
        }

        $produit->deleted_at = date('Y-m-d H:i:s');
        $produit->save();
        return true;
    }

    public function hardDeleteProduit(int $id): bool
    {
        $produit = $this->getProduitById($id, true);
        if ($produit === null) {
            return false;
        }

        $rows = $this->query(
            'SELECT COUNT(*) AS lignes FROM ligne_facture WHERE produit_id = :produit_id',
            ['produit_id' => $id]
        );
        if (!is_array($rows) || $rows === [] || (int) $rows[0]->lignes > 0) {
            return false;
        }

        return (bool) $produit->delete();
    }


    /**
     * @return array<int, Produit>
     */
    public function getProduitsWithPagination(int $limit, int $offset): array
    {
        $rows = $this->query(
            'SELECT * FROM produit
             WHERE deleted_at IS NULL
             ORDER BY nom ASC
             LIMIT :limit OFFSET :offset',
            [
                'limit' => max(1, $limit),
                'offset' => max(0, $offset),
            ]
        );

        return is_array($rows) ? self::onlyProduits($rows) : [];
    }

    public function countProduits(): int
    {
        $rows = $this->query('SELECT COUNT(*) AS total FROM produit WHERE deleted_at IS NULL');
        return is_array($rows) && $rows !== [] ? (int) ($rows[0]->total ?? 0) : 0;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function copyProduitFields(array $data): void
    {
        foreach (
            ['categorie_id', 'nom', 'type', 'description', 'prix_unitaire', 'quantite_stock', 'actif'] as $field
        ) {
            if (array_key_exists($field, $data)) {
                $this->{$field} = $data[$field];
            }
        }
    }


    /**
     * @param array<int, mixed> $rows
     * @return array<int, Produit>
     */
    private static function onlyProduits(array $rows): array
    {
        $produits = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $produits[] = $row;
            }
        }

        return $produits;
    }

    /**
     * @return array<int, Produit>
     */
    public function getProduitsAvecCategorie(int $limit, int $offset): array
    {
        $sql = "SELECT p.*, c.nom AS categorie_nom
                FROM produit p
                LEFT JOIN categorie c ON p.categorie_id = c.id
                WHERE p.deleted_at IS NULL
                ORDER BY p.nom ASC
                LIMIT :limit OFFSET :offset";

        $rows = $this->query($sql, [
            'limit' => max(1, $limit),
            'offset' => max(0, $offset),
        ]);

        return is_array($rows) ? self::onlyProduits($rows) : [];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, Produit>
     */
    public function searchProduits(array $filters, int $limit, int $offset): array
    {
        $allowedSort = [
            'nom' => 'p.nom',
            'categorie_nom' => 'c.nom',
            'type' => 'p.type',
            'prix_unitaire' => 'p.prix_unitaire',
            'quantite_stock' => 'p.quantite_stock',
            'actif' => 'p.actif',
        ];

        $sort = isset($filters['sort']) && is_string($filters['sort']) && isset($allowedSort[$filters['sort']])
            ? $filters['sort']
            : 'nom';
        $dir = isset($filters['dir']) && strtoupper((string) $filters['dir']) === 'DESC' ? 'DESC' : 'ASC';

        [$where, $params] = $this->buildSearchFilters($filters);
        $sql = "SELECT p.*, c.nom AS categorie_nom
                FROM produit p
                LEFT JOIN categorie c ON p.categorie_id = c.id";

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY ' . $allowedSort[$sort] . ' ' . $dir . ', p.id ' . $dir
            . ' LIMIT :limit OFFSET :offset';
        $params['limit'] = max(1, $limit);
        $params['offset'] = max(0, $offset);

        $rows = $this->query($sql, $params);

        return is_array($rows) ? self::onlyProduits($rows) : [];
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function countProduitsFiltres(array $filters): int
    {
        [$where, $params] = $this->buildSearchFilters($filters);
        $sql = 'SELECT COUNT(*) AS total
                FROM produit p
                LEFT JOIN categorie c ON p.categorie_id = c.id';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $rows = $this->query($sql, $params);
        if (!is_array($rows) || $rows === []) {
            return 0;
        }

        return (int) ($rows[0]->total ?? 0);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0: array<int, string>, 1: array<string, mixed>}
     */
    private function buildSearchFilters(array $filters): array
    {
        $where = [];
        $params = [];
        $where[] = 'p.deleted_at IS NULL';
        if (($filters['stock'] ?? null) === 'bas') {
            $where[] = "p.actif = 1 AND p.type = 'produit' AND p.quantite_stock <= " . self::SEUIL_STOCK_BAS;
        }
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';

        if ($search !== '') {
            $where[] = '(p.nom LIKE :search OR p.description LIKE :search OR c.nom LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        if (($filters['statut'] ?? null) === 'actif') {
            $where[] = 'p.actif = 1';
        } elseif (($filters['statut'] ?? null) === 'inactif') {
            $where[] = 'p.actif = 0';
        }

        $categorieId = $filters['categorie_id'] ?? null;
        if (is_int($categorieId) && $categorieId > 0) {
            $where[] = 'p.categorie_id = :categorie_id';
            $params['categorie_id'] = $categorieId;
        }

        return [$where, $params];
    }

    public function getProduitByIdAvecCategorie(int $id): ?self
    {
        $sql = "SELECT p.*, c.nom AS categorie_nom
                FROM produit p
                LEFT JOIN categorie c ON p.categorie_id = c.id
                WHERE p.id = :id AND p.deleted_at IS NULL";

        $rows = $this->query($sql, [
            'id' => $id,
        ]);

        return is_array($rows) && count($rows) > 0 && $rows[0] instanceof self ? $rows[0] : null;
    }

    /**
     * @return array<int, Produit>
     */
    public function getDeletedProduits(): array
    {
        $sql = 'SELECT p.*, c.nom AS categorie_nom
                FROM produit p
                LEFT JOIN categorie c ON p.categorie_id = c.id
                WHERE p.deleted_at IS NOT NULL
                ORDER BY p.deleted_at DESC, p.nom ASC';
        $rows = $this->query($sql);

        return is_array($rows) ? self::onlyProduits($rows) : [];
    }

    public function restoreProduit(int $id): bool
    {
        $produit = $this->getProduitById($id, true);
        if ($produit === null || $produit->deleted_at === null) {
            return false;
        }

        $produit->deleted_at = null;
        $produit->save();
        return true;
    }

    public function countProduitsStockBas(): int
    {
        $sql = "SELECT COUNT(*) AS nb
                FROM produit
                WHERE deleted_at IS NULL
                  AND actif = 1
                  AND type = 'produit'
                  AND quantite_stock <= :seuil";

        $rows = $this->query($sql, ['seuil' => self::SEUIL_STOCK_BAS]);

        return is_array($rows) && isset($rows[0]) ? (int) $rows[0]->nb : 0;
    }
}
