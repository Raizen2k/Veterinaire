<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class AuthViewsTest extends TestCase
{
    /** @var Environment */
    private $twig;

    protected function setUp(): void
    {
        $loader = new FilesystemLoader(__DIR__ . '/../../app/views');
        $this->twig = new Environment($loader);
    }

    public function testLoginFormKeepsItsPostTargetAndFields(): void
    {
        $html = $this->render('auth/login.twig');

        $this->assertStringContainsString('method="POST" action="/login"', $html);
        $this->assertStringContainsString('name="identifiant"', $html);
        $this->assertStringContainsString('name="mot_de_passe"', $html);
        $this->assertStringContainsString('href="/css/app.css"', $html);
        $this->assertStringContainsString('src="/js/app.js"', $html);
    }

    public function testAccountCreationFormKeepsItsPostTargetAndFields(): void
    {
        $html = $this->render('auth/creer-compte.twig');

        $this->assertStringContainsString('method="POST" action="/utilisateurs/nouveau"', $html);
        $this->assertStringContainsString('name="nom_utilisateur"', $html);
        $this->assertStringContainsString('name="courriel"', $html);
        $this->assertStringContainsString('name="mot_de_passe"', $html);
        $this->assertStringContainsString('name="role_id"', $html);
    }

    public function testAccountValidationEscapesDisplayedValuesAndNeverShowsPassword(): void
    {
        $html = $this->render('auth/validation-compte.twig', [
            'nom_utilisateur' => '<script>alert(1)</script>',
            'courriel' => 'user@example.test',
            'role' => 'Vétérinaire',
        ]);

        $this->assertStringContainsString('method="POST" action="/utilisateurs/confirmer"', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('user@example.test', $html);
        $this->assertStringContainsString('Vétérinaire', $html);
        $this->assertStringNotContainsString('mot_de_passe', $html);
        $this->assertStringNotContainsString('password', $html);
    }

    /**
     * @param array<string, string> $data
     */
    private function render(string $template, array $data = []): string
    {
        return $this->twig->render($template, array_merge([
            'base_url' => '/',
            'csp_nonce' => 'test-nonce',
            'app_env' => 'testing',
            'database_enabled' => true,
        ], $data));
    }
}
