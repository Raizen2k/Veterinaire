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
        $rows = $client->order('nom ASC, prenom ASC')->findAll();

        return self::onlyClients($rows);
    }

    public function getClientById(int $id): ?self
    {
        $client = $this->find($id);

        if (!$client instanceof self || !$client->isHydrated()) {
            return null;
        }

        return $client;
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

    public function deleteClient(int $id): bool
    {
        $client = $this->getClientById($id);
        return $client !== null && (bool) $client->delete();
    }

    /**
     * @return array<int, Client>
     */
    public function searchClients(string $term): array
    {
        $pattern = '%' . $term . '%';
        $client = new self($this->getDatabaseConnection());
        $client->like('nom', $pattern, 'or');
        $client->like('prenom', $pattern, 'or');
        $client->like('courriel', $pattern, 'or');
        $client->like('telephone', $pattern, 'or');
        $client->order('nom ASC, prenom ASC');

        return self::onlyClients($client->findAll());
    }

    /**
     * @return array<int, Client>
     */
    public function getClientsWithPagination(int $limit, int $offset): array
    {
        $client = new self($this->getDatabaseConnection());
        $client->order('nom ASC, prenom ASC')
            ->limit(max(1, $limit))
            ->offset(max(0, $offset));

        return self::onlyClients($client->findAll());
    }

    public function countClients(): int
    {
        return (new self($this->getDatabaseConnection()))->count();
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
}
