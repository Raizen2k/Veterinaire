<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ClientController;
use App\Model\Client;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\Engine;
use flight\database\SimplePdo;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class ClientControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/veterinaire_client_controller_' . uniqid('', true) . '.sqlite';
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

        $clientModel = new Client($this->db);
        for ($index = 1; $index <= 12; $index++) {
            $clientModel->createClient([
                'nom' => 'Client ' . str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'prenom' => 'Test',
            ]);
        }
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testListeClientRendersRequestedPage(): void
    {
        $data = $this->renderClientList(['page' => '2']);

        $this->assertCount(2, $data['clients']);
        $this->assertSame(2, $data['currentPage']);
        $this->assertSame(2, $data['totalPages']);
        $this->assertSame(12, $data['totalClients']);
        $this->assertSame(1, $data['previousPage']);
        $this->assertSame(3, $data['nextPage']);
        $this->assertSame('Client 11', $data['clients'][0]->nom);
    }

    public function testListeClientFallsBackToFirstPageForInvalidPage(): void
    {
        $data = $this->renderClientList(['page' => 'pas-un-nombre']);

        $this->assertSame(1, $data['currentPage']);
        $this->assertCount(10, $data['clients']);
        $this->assertSame('Client 01', $data['clients'][0]->nom);
    }

    public function testDetailClientRendersExistingClient(): void
    {
        $renderedClient = null;
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'clients/detail',
                $this->callback(static function (array $data) use (&$renderedClient): bool {
                    $renderedClient = $data['client'] ?? null;
                    return $renderedClient instanceof Client;
                })
            );

        (new ClientController($app, $this->db))->detailClient(1);

        $this->assertInstanceOf(Client::class, $renderedClient);
        $this->assertSame('Client 01', $renderedClient->nom);
    }

    public function testDetailClientHaltsWith404ForMissingClient(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt', 'render'])
            ->getMock();

        $app->expects($this->once())
            ->method('halt')
            ->with(404, 'Client introuvable');
        $app->expects($this->never())
            ->method('render');

        (new ClientController($app, $this->db))->detailClient(999);
    }

    /**
     * @param array<string, string> $query
     * @return array<string, mixed>
     */
    private function renderClientList(array $query): array
    {
        $request = $this->getMockBuilder(Request::class)
            ->disableOriginalConstructor()
            ->getMock();
        $request->query = new Collection($query);
        $renderedData = [];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render'])
            ->getMock();

        $app->expects($this->once())
            ->method('request')
            ->willReturn($request);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'clients/liste',
                $this->callback(static function (array $data) use (&$renderedData): bool {
                    $renderedData = $data;
                    return true;
                })
            );

        (new ClientController($app, $this->db))->listeClient();

        return $renderedData;
    }

    public function testDeleteClientRemovesClientAndRedirects(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();

        $app->expects($this->once())
            ->method('redirect')
            ->with('/clients');

        (new ClientController($app, $this->db))->deleteClient(1);

        $this->assertNull((new Client($this->db))->getClientById(1));
    }

    public function testDeleteClientRenders404ForMissingClient(): void
    {
        $response = $this->getMockBuilder(\flight\net\Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['status'])
            ->getMock();
        $response->expects($this->once())
            ->method('status')
            ->with(404);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['response', 'render'])
            ->getMock();

        $app->expects($this->once())
            ->method('response')
            ->willReturn($response);
        $app->expects($this->once())
            ->method('render')
            ->with('errors/404', ['message' => 'Client introuvable']);

        (new ClientController($app, $this->db))->deleteClient(999);
    }
}
