<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class ClientViewsTest extends TestCase
{
    /** @var Environment */
    private $twig;

    protected function setUp(): void
    {
        $loader = new FilesystemLoader(__DIR__ . '/../../app/views');
        $this->twig = new Environment($loader);
    }

    public function testNewClientFormKeepsOldValuesAndDisplaysErrors(): void
    {
        $html = $this->twig->render('clients/nouveau.twig', [
            'base_url' => '/',
            'csp_nonce' => 'test-nonce',
            'app_env' => 'testing',
            'database_enabled' => true,
            'old' => [
                'nom' => '<script>alert(1)</script>',
                'prenom' => 'Miora',
                'telephone' => '0340000001',
                'courriel' => 'miora@example.test',
                'adresse' => 'Antananarivo',
            ],
            'errors' => ['Le nom est obligatoire.'],
        ]);

        $this->assertStringContainsString('method="post" action="/clients/nouveau"', $html);
        $this->assertStringContainsString('name="nom"', $html);
        $this->assertStringContainsString('name="prenom"', $html);
        $this->assertStringContainsString('name="telephone"', $html);
        $this->assertStringContainsString('name="courriel"', $html);
        $this->assertStringContainsString('name="adresse"', $html);
        $this->assertStringContainsString('value="&lt;script&gt;alert(1)&lt;/script&gt;"', $html);
        $this->assertStringContainsString('value="Miora"', $html);
        $this->assertStringContainsString('value="0340000001"', $html);
        $this->assertStringContainsString('value="miora@example.test"', $html);
        $this->assertStringContainsString('value="Antananarivo"', $html);
        $this->assertStringContainsString('Le nom est obligatoire.', $html);
    }

    public function testClientListLinksToNewClientForm(): void
    {
        $html = $this->twig->render('clients/liste.twig', [
            'base_url' => '/',
            'csp_nonce' => 'test-nonce',
            'app_env' => 'testing',
            'database_enabled' => true,
            'clients' => [],
            'totalClients' => 0,
            'currentPage' => 1,
            'totalPages' => 1,
            'previousPage' => 0,
            'nextPage' => 2,
        ]);

        $this->assertStringContainsString('href="/clients/nouveau">Nouveau client</a>', $html);
        $this->assertStringContainsString('Aucun client enregistré', $html);
        $this->assertStringNotContainsString('<table', $html);
    }

    public function testClientListShowsTableInsteadOfEmptyStateWhenRecordsExist(): void
    {
        $html = $this->twig->render('clients/liste.twig', [
            'base_url' => '/',
            'csp_nonce' => 'test-nonce',
            'app_env' => 'testing',
            'database_enabled' => true,
            'clients' => [[
                'id' => 12,
                'nom' => 'Rasoanaivo',
                'prenom' => 'Miora',
                'telephone' => '0340000001',
                'courriel' => 'miora@example.test',
                'adresse' => 'Antananarivo',
            ]],
            'totalClients' => 1,
            'currentPage' => 1,
            'totalPages' => 1,
            'previousPage' => 0,
            'nextPage' => 2,
        ]);

        $this->assertStringContainsString('<table class="data-table">', $html);
        $this->assertStringContainsString('Rasoanaivo', $html);
        $this->assertStringNotContainsString('Aucun client enregistré', $html);
    }
}
