<?php

declare(strict_types=1);

namespace App\Security;

final class InternalRedirect
{
    /**
     * @param mixed $destination
     */
    public static function sanitize($destination): ?string
    {
        if (
            !is_string($destination)
            || $destination === ''
            || $destination[0] !== '/'
            || substr($destination, 0, 2) === '//'
            || preg_match('/[\x00-\x20\x7f\\\\]/', $destination) === 1
        ) {
            return null;
        }

        $parts = parse_url($destination);
        if (
            !is_array($parts)
            || !isset($parts['path'])
            || isset($parts['scheme'])
            || isset($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])
        ) {
            return null;
        }

        $decodedPath = rawurldecode($parts['path']);
        if (
            $decodedPath === ''
            || $decodedPath[0] !== '/'
            || substr($decodedPath, 0, 2) === '//'
            || preg_match('/[\x00-\x20\x7f\\\\]/', $decodedPath) === 1
        ) {
            return null;
        }

        $normalizedPath = strtolower(rtrim($decodedPath, '/'));
        if ($normalizedPath === '/login' || $normalizedPath === '/logout') {
            return null;
        }

        return $destination;
    }
}
