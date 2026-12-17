<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;

/**
 * ActiveRecord model for clinic clients.
 *
 * @property int         $id
 * @property string      $nom
 * @property string      $prenom
 * @property string|null $telephone
 * @property string|null $courriel
 * @property string|null $adresse
 * @property string|null $deleted_at
 * @method self order(string $field, ...$fields)
 */
class Client extends ActiveRecord
{
    /**
     * @param mixed $databaseConnection PDO or SimplePdo-compatible connection
     */
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'client');
    }

    /**
     * @return array<int, Client>
     */
    public function getAllClients(): array
    {
        $client = new self($this->getDatabaseConnection());
        $rows = $client->query('SELECT * FROM client WHERE deleted_at IS NULL ORDER BY nom ASC, prenom ASC');

        return is_array($rows) ? self::onlyClients($rows) : [];
    }

    public function getClientById(int $id, bool $includeDeleted = false): ?self
    {
        $sql = 'SELECT * FROM client WHERE id = :id';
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
    public function createClient(array $data): int
    {
        $client = new self($this->getDatabaseConnection());
        $client->copyClientFields($data);
        $client->insert();

        return (int) $client->id;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateClient(int $id, array $data): bool
    {
        $client = $this->getClientById($id);
        if ($client === null) {
            return false;
        }

        $client->copyClientFields($data);
        $client->save();

        return true;
    }

    public function softDeleteClient(int $id): bool
    {
        $client = $this->getClientById($id);
        if ($client === null) {
            return false;
        }

        $client->deleted_at = date('Y-m-d H:i:s');
        $client->save();
        return true;
    }

    public function hardDeleteClient(int $id): bool
    {
        $client = $this->getClientById($id, true);
        if ($client === null) {
            return false;
        }

        $rows = $this->query(
            'SELECT
                (SELECT COUNT(*) FROM animal WHERE client_id = :animal_client_id) AS animals,
                (SELECT COUNT(*) FROM facture WHERE client_id = :facture_client_id) AS factures',
            [
                'animal_client_id' => $id,
                'facture_client_id' => $id,
            ]
        );
        if (!is_array($rows) || $rows === [] || (int) $rows[0]->animals > 0 || (int) $rows[0]->factures > 0) {
            return false;
        }

        return (bool) $client->delete();
    }

    /**
     * @return array<int, Client>
     */
    public function searchClients(string $term): array
    {
        $pattern = '%' . $term . '%';
        $client = new self($this->getDatabaseConnection());
        $rows = $client->query(
            'SELECT * FROM client
             WHERE deleted_at IS NULL
               AND (nom LIKE :search OR prenom LIKE :search OR courriel LIKE :search OR telephone LIKE :search)
             ORDER BY nom ASC, prenom ASC',
            ['search' => $pattern]
        );

        return is_array($rows) ? self::onlyClients($rows) : [];
    }

    /**
     * @return array<int, Client>
     */
    public function getClientsWithPagination(int $limit, int $offset): array
    {
        $client = new self($this->getDatabaseConnection());
        $rows = $client->query(
            'SELECT * FROM client
             WHERE deleted_at IS NULL
             ORDER BY nom ASC, prenom ASC
             LIMIT :limit OFFSET :offset',
            [
                'limit' => max(1, $limit),
                'offset' => max(0, $offset),
            ]
        );

        return is_array($rows) ? self::onlyClients($rows) : [];
    }

    public function countClients(): int
    {
        $rows = $this->query('SELECT COUNT(*) AS total FROM client WHERE deleted_at IS NULL');
        return is_array($rows) && $rows !== [] ? (int) ($rows[0]->total ?? 0) : 0;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<int, Client>
     */
    public function searchClientsFiltres(array $filters, int $limit, int $offset): array
    {
        $allowedSort = [
            'nom' => 'nom',
            'prenom' => 'prenom',
            'telephone' => 'telephone',
            'courriel' => 'courriel',
            'adresse' => 'adresse',
        ];
        $sort = isset($filters['sort']) && is_string($filters['sort']) && isset($allowedSort[$filters['sort']])
            ? $filters['sort']
            : 'nom';
        $dir = isset($filters['dir']) && strtoupper((string) $filters['dir']) === 'DESC' ? 'DESC' : 'ASC';

        [$where, $params] = $this->buildClientFilters($filters);
        $sql = 'SELECT * FROM client';

        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY ' . $allowedSort[$sort] . ' ' . $dir
            . ', id ' . $dir . ' LIMIT :limit OFFSET :offset';
        $params['limit'] = max(1, $limit);
        $params['offset'] = max(0, $offset);

        $rows = $this->query($sql, $params);

        return is_array($rows) ? self::onlyClients($rows) : [];
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function countClientsFiltres(array $filters): int
    {
        [$where, $params] = $this->buildClientFilters($filters);
        $sql = 'SELECT COUNT(*) AS total FROM client';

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
    private function buildClientFilters(array $filters): array
    {
        $where = [];
        $params = [];
        $where[] = 'deleted_at IS NULL';
        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';

        if ($search !== '') {
            $where[] = '(nom LIKE :search OR prenom LIKE :search OR telephone LIKE :search OR courriel LIKE :search OR adresse LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }

        return [$where, $params];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function copyClientFields(array $data): void
    {
        foreach (['nom', 'prenom', 'telephone', 'courriel', 'adresse'] as $field) {
            if (array_key_exists($field, $data)) {
                $this->{$field} = $data[$field];
            }
        }
    }

    /**
     * @param array<int, ActiveRecord> $rows
     * @return array<int, Client>
     */
    private static function onlyClients(array $rows): array
    {
        $clients = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $clients[] = $row;
            }
        }

        return $clients;
    }

    /**
     * @return array<int, Client>
     */
    public function getDeletedClients(): array
    {
        $sql = 'SELECT * FROM client WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC, nom ASC, prenom ASC';
        $rows = $this->query($sql);

        return is_array($rows) ? self::onlyClients($rows) : [];
    }

    public function restoreClient(int $id): bool
    {
        $client = $this->getClientById($id, true);
        if ($client === null || $client->deleted_at === null) {
            return false;
        }

        $client->deleted_at = null;
        $client->save();

        return true;
    }
}
