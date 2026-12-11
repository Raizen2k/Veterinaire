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
 * @method self order(string $field, ...$fields)
 */
class Produit extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO or SimplePdo-compatible connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'produit');
    }

    public function getAllProduits(): array
    {
        $produit = new self($this->getDatabaseConnection());
        $rows = $produit->order('nom ASC')->findAll();

        return self::onlyProduits($rows);
    }

    /**
     * Produits et prestations proposables sur une facture (actif = 1).
     *
     * @return array<int, Produit>
     */
    public function getProduitsActifs(): array
    {
        $produit = new self($this->getDatabaseConnection());
        $rows = $produit->eq('actif', 1)->order('nom ASC')->findAll();

        return self::onlyProduits($rows);
    }

    public function getProduitById(int $id): ?self
    {
        $produit = $this->find($id);

        if (!$produit instanceof self || !$produit->isHydrated()) {
            return null;
        }

        return $produit;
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

    public function deleteProduit(int $id): bool
    {
        $produit = $this->getProduitById($id);
        return $produit !== null && (bool) $produit->delete();
    }


    public function getProduitsWithPagination(int $limit, int $offset): array
    {
        $produit = new self($this->getDatabaseConnection());
        $produit->limit(max(1, $limit))
            ->offset(max(0, $offset));

        return self::onlyProduits($produit->findAll());
    }

    public function countProduits(): int
    {
        return (new self($this->getDatabaseConnection()))->count();
    }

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
                ORDER BY p.nom ASC
                LIMIT :limit OFFSET :offset";

        $rows = $this->query($sql, [
            'limit' => max(1, $limit),
            'offset' => max(0, $offset),
        ]);

        return is_array($rows) ? self::onlyProduits($rows) : [];
    }

    public function getProduitByIdAvecCategorie(int $id): ?self
    {
        $sql = "SELECT p.*, c.nom AS categorie_nom
                FROM produit p
                LEFT JOIN categorie c ON p.categorie_id = c.id
                WHERE p.id = :id";

        $rows = $this->query($sql, [
            'id' => $id,
        ]);

        return is_array($rows) && count($rows) > 0 && $rows[0] instanceof self ? $rows[0] : null;
    }
}
