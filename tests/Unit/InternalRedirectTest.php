<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Security\InternalRedirect;
use PHPUnit\Framework\TestCase;

class InternalRedirectTest extends TestCase
{
    /**
     * @dataProvider unsafeDestinations
     * @param mixed $destination
     */
    public function testRejectsUnsafeOrNonReturnDestinations($destination): void
    {
        $this->assertNull(InternalRedirect::sanitize($destination));
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public function unsafeDestinations(): array
    {
        return [
            'external URL' => ['https://evil.example/steal'],
            'protocol-relative URL' => ['//evil.example/steal'],
            'encoded protocol-relative path' => ['/%2f%2fevil.example/steal'],
            'backslash path' => ['/\\evil.example/steal'],
            'login loop' => ['/login?from=elsewhere'],
            'logout loop' => ['/logout/'],
            'non-string value' => [['/clients']],
        ];
    }

    /**
     * @dataProvider safeDestinations
     */
    public function testPreservesInternalPathAndQuery(string $destination): void
    {
        $this->assertSame($destination, InternalRedirect::sanitize($destination));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public function safeDestinations(): array
    {
        return [
            'client list' => ['/clients'],
            'filtered page' => ['/clients?page=2&sort=nom'],
            'nested protected page' => ['/posts/42'],
            'application root' => ['/'],
        ];
    }
}
