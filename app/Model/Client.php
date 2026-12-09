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
