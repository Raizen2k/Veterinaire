<?php

declare(strict_types=1);

namespace App\Security;

final class InternalRedirect
{
    /**
     * @param mixed $referrer
     */
    public static function fromReferrer(
        $referrer,
        string $scheme,
        string $host,
        string $basePath = ''
    ): ?string {
        if (!is_string($referrer) || $referrer === '') {
            return null;
        }

        $parts = parse_url($referrer);
        if (!is_array($parts)) {
            return null;
        }

        if (isset($parts['scheme']) || isset($parts['host'])) {
            if (
                !isset($parts['scheme'], $parts['host'])
                || strtolower($parts['scheme']) !== strtolower($scheme)
            ) {
                return null;
            }

            $referrerHost = strtolower($parts['host']);
            if (isset($parts['port'])) {
                $referrerHost .= ':' . $parts['port'];
            }

            if (strtolower($host) !== $referrerHost) {
                return null;
            }
        } elseif (substr($referrer, 0, 1) !== '/') {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $path = isset($parts['path']) ? $parts['path'] : '/';
        $basePath = rtrim($basePath, '/');
        if (
            $basePath !== ''
            && ($path === $basePath || strpos($path, $basePath . '/') === 0)
        ) {
            $path = substr($path, strlen($basePath));
        }
        if ($path === '') {
            $path = '/';
        }

        $destination = $path;
        if (isset($parts['query'])) {
            $destination .= '?' . $parts['query'];
        }

        return self::sanitize($destination);
    }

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
