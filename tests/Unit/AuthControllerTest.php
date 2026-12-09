<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Model\Utilisateur;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    public function testSuccessfulLoginRedirectsToInternalReturnUrlAndConsumesIt(): void
    {
        $this->assertLoginRedirect('/clients?page=2', '/clients?page=2');
    }

    public function testSuccessfulLoginCanReturnToAnotherProtectedPage(): void
    {
        $this->assertLoginRedirect('/posts/42', '/posts/42');
    }

    public function testSuccessfulDirectLoginRedirectsToHome(): void
    {
        $this->assertLoginRedirect(null, '/');
    }

    public function testExternalSessionDestinationFallsBackToHome(): void
    {
        $this->assertLoginRedirect('https://evil.example/steal', '/');
    }

    /**
     * @param mixed $returnUrl
     */
    private function assertLoginRedirect($returnUrl, string $expectedDestination): void
    {
        $request = $this->getMockBuilder(Request::class)
            ->disableOriginalConstructor()
            ->getMock();
        $request->data = new Collection([
            'identifiant' => 'alice',
            'mot_de_passe' => 'secret',
        ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->expects($this->once())
            ->method('request')
            ->willReturn($request);
        $app->expects($this->once())
            ->method('redirect')
            ->with($expectedDestination);

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'delete', 'regenerate', 'set'])
            ->getMock();
        $session->expects($this->once())
            ->method('get')
            ->with('auth_return_to')
            ->willReturn($returnUrl);
        $session->expects($this->once())
            ->method('delete')
            ->with('auth_return_to');
        $session->expects($this->once())
            ->method('regenerate')
            ->with(true);
        $session->expects($this->exactly(3))
            ->method('set');

        $utilisateurModel = $this->getMockBuilder(Utilisateur::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['findByIdentifiant'])
            ->getMock();
        $utilisateurModel->expects($this->once())
            ->method('findByIdentifiant')
            ->with('alice')
            ->willReturn([
                'id' => 7,
                'nom_utilisateur' => 'alice',
                'mot_de_passe' => password_hash('secret', PASSWORD_DEFAULT),
                'role' => 'veterinaire',
            ]);

        $controller = new AuthController($app, $session, $utilisateurModel);
        ob_start();
        $controller->seConnecter();
        $output = ob_get_clean();

        $this->assertSame('', $output);
    }
}
