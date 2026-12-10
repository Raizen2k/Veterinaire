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
     * @dataProvider roleLabels
     */
    public function testHeaderShowsConnectedUserAndFrenchRoleLabel(string $role, string $label): void
    {
        $html = $this->render('welcome.twig', [
            'user_id' => 12,
            'user_nom_utilisateur' => 'Miora',
            'user_role' => $role,
            'message' => 'Bienvenue.',
            'env' => 'testing',
            'debug' => false,
        ]);

        $this->assertStringContainsString('Miora', $html);
        $this->assertStringContainsString($label, $html);
        $this->assertStringContainsString('aria-label="Compte connecté"', $html);
        $this->assertStringContainsString('href="/logout">Se déconnecter</a>', $html);
        $this->assertStringNotContainsString('>Se connecter</a>', $html);
        $this->assertStringNotContainsString('Posts (exemple)', $html);
        $this->assertStringNotContainsString('API (exemple)', $html);
        $this->assertStringNotContainsString('Tester FlightPHP', $html);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public function roleLabels(): array
    {
        return [
            'administrator' => ['administrateur', 'Administrateur'],
            'veterinarian' => ['veterinaire', 'Vétérinaire'],
            'reception' => ['accueil', 'Accueil'],
        ];
    }

    public function testHeaderOffersLoginLinkWhenSessionIsDisconnected(): void
    {
        $html = $this->render('welcome.twig', [
            'message' => 'Bienvenue.',
            'env' => 'testing',
            'debug' => false,
        ]);

        $this->assertStringContainsString('href="/login">Se connecter</a>', $html);
        $this->assertStringNotContainsString('aria-label="Compte connecté"', $html);
        $this->assertStringNotContainsString('href="/logout">Se déconnecter</a>', $html);
    }

    public function testHeaderEscapesConnectedUsername(): void
    {
        $html = $this->render('welcome.twig', [
            'user_id' => 12,
            'user_nom_utilisateur' => '<script>alert(1)</script>',
            'user_role' => 'accueil',
            'message' => 'Bienvenue.',
            'env' => 'testing',
            'debug' => false,
        ]);

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }

    /**
     * @param array<string, mixed> $data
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
