<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * @property int $id
 * @property string $nom
 * @property string|null $description
 * @method self order(string $field, ...$fields)
 */
class Categorie extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO or SimplePdo-compatible connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'categorie');
    }

    /**
     * @return array<int, Categorie>
     */
    public function getAllCategories(): array
    {
        $categorie = new self($this->getDatabaseConnection());
        $rows = $categorie->order('nom ASC')->findAll();

        return self::onlyCategories($rows);
    }

    public function getCategorieById(int $id): ?self
    {
        $categorie = $this->find($id);

        if (!$categorie instanceof self || !$categorie->isHydrated()) {
            return null;
        }

        return $categorie;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createCategorie(array $data): int
    {
        $categorie = new self($this->getDatabaseConnection());
        $categorie->copyCategorieFields($data);
        $categorie->insert();

        return (int) $categorie->id;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateCategorie(int $id, array $data): bool
    {
        $categorie = $this->getCategorieById($id);
        if ($categorie === null) {
            return false;
        }

        $categorie->copyCategorieFields($data);
        $categorie->save();

        return true;
    }

    public function deleteCategorie(int $id): bool
    {
        $categorie = $this->getCategorieById($id);

        return $categorie !== null && (bool) $categorie->delete();
    }

    /**
     * @return array<int, Categorie>
     */
    public function getCategoriesWithPagination(int $limit, int $offset): array
    {
        $categorie = new self($this->getDatabaseConnection());
        $rows = $categorie->order('nom ASC')
            ->limit(max(1, $limit))
            ->offset(max(0, $offset))
            ->findAll();

        return self::onlyCategories($rows);
    }

    public function countCategories(): int
    {
        return (new self($this->getDatabaseConnection()))->count();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function copyCategorieFields(array $data): void
    {
        foreach (['nom', 'description'] as $field) {
            if (array_key_exists($field, $data)) {
                $this->{$field} = $data[$field];
            }
        }
    }

    /**
     * @param array<int, ActiveRecord> $rows
     * @return array<int, Categorie>
     */
    private static function onlyCategories(array $rows): array
    {
        $categories = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $categories[] = $row;
            }
        }

        return $categories;
    }
}
