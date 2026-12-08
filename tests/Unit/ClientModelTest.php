<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Client;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class ClientModelTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/veterinaire_clients_' . uniqid('', true) . '.sqlite';
        $config = new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => $this->dbPath,
            ],
        ]);

        $this->db = DatabaseFactory::create($config);
        $this->db->exec(
            'CREATE TABLE client (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                prenom TEXT NOT NULL,
                telephone TEXT,
                courriel TEXT,
                adresse TEXT
            )'
        );
    }

 protected function tearDown(): void
{
    unset($this->db);
    gc_collect_cycles();

    if (is_file($this->dbPath)) {
        unlink($this->dbPath);
    }
}

    public function testClientCrudSearchAndPagination(): void
    {
        $model = new Client($this->db);
        $rakotoId = $model->createClient([
            'nom' => 'Rakoto',
            'prenom' => 'Miora',
            'telephone' => '0340000001',
            'courriel' => 'miora@example.test',
            'adresse' => 'Antananarivo',
        ]);
        $model->createClient([
            'nom' => 'Rabe',
            'prenom' => 'Tiana',
        ]);

        $client = $model->getClientById($rakotoId);
        $this->assertNotNull($client);
        $this->assertSame('Miora', $client->prenom);
        $this->assertCount(1, $model->searchClients('miora@example'));
        $this->assertCount(1, $model->getClientsWithPagination(1, 0));
        $this->assertSame(2, $model->countClients());
        $this->assertCount(2, $model->getAllClients());

        $this->assertTrue($model->updateClient($rakotoId, [
            'telephone' => '0341111111',
        ]));
        $updatedClient = $model->getClientById($rakotoId);
        $this->assertNotNull($updatedClient);
        $this->assertSame('0341111111', $updatedClient->telephone);
        $this->assertTrue($model->deleteClient($rakotoId));
        $this->assertNull($model->getClientById($rakotoId));
        $this->assertFalse($model->updateClient(999, ['nom' => 'Inconnu']));
    }

    public function testSqliteConnectionsEnableForeignKeys(): void
    {
        $this->db->exec('CREATE TABLE parent (id INTEGER PRIMARY KEY)');
        $this->db->exec(
            'CREATE TABLE child (
                parent_id INTEGER NOT NULL,
                FOREIGN KEY (parent_id) REFERENCES parent(id)
            )'
        );
        $statement = $this->db->prepare('INSERT INTO child (parent_id) VALUES (?)');

        $this->expectException(\PDOException::class);
        $statement->execute([1]);
    }
}
