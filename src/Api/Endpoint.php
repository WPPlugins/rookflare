<?php

declare(strict_types=1);

namespace Rookflare\Api;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Where checks are sent. ROOKFLARE_ENDPOINT in wp-config.php points the plugin at another Rookflare,
 * over https, or over plain http only to a local host.
 */
final class Endpoint
{
    public const DEFAULT_URL = 'https://app.rookflare.com/api/webhooks/deploy';

    private const CONFIG_CONSTANT = 'ROOKFLARE_ENDPOINT';
    private const LOCAL_HOSTS = ['localhost', '127.0.0.1', '[::1]', 'host.docker.internal'];
    private const LOCAL_SUFFIXES = ['.localhost', '.test', '.local'];

    public function __construct(public readonly string $url)
    {
    }

    public static function fromConfig(): self
    {
        $configured = defined(self::CONFIG_CONSTANT) ? constant(self::CONFIG_CONSTANT) : null;

        return new self(is_string($configured) && self::isAllowed($configured) ? $configured : self::DEFAULT_URL);
    }

    public static function isAllowed(string $url): bool
    {
        $parts = self::parse($url);

        if ($parts === null) {
            return false;
        }

        return $parts['scheme'] === 'https' || ($parts['scheme'] === 'http' && self::isLocal($parts['host']));
    }

    public function isDefault(): bool
    {
        return $this->url === self::DEFAULT_URL;
    }

    /**
     * Links from an answer are shown only when they point at the Rookflare that answered: https on the same host
     * and port, or, for a local Rookflare, any local address (its dashboard runs on another port).
     */
    public function isTrustedLink(string $url): bool
    {
        $link = self::parse($url);
        $endpoint = self::parse($this->url);

        if ($link === null || $endpoint === null) {
            return false;
        }

        if (self::isLocal($endpoint['host'])) {
            return self::isLocal($link['host']);
        }

        return $link['scheme'] === 'https' && $link['host'] === $endpoint['host'] && $link['port'] === $endpoint['port'];
    }

    /**
     * @return array{scheme: string, host: string, port: int}|null
     */
    private static function parse(string $url): ?array
    {
        $parts = wp_parse_url($url);

        if (!is_array($parts) || !isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);

        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return [
            'scheme' => $scheme,
            'host' => strtolower($parts['host']),
            'port' => $parts['port'] ?? ($scheme === 'https' ? 443 : 80),
        ];
    }

    private static function isLocal(string $host): bool
    {
        if (in_array($host, self::LOCAL_HOSTS, true)) {
            return true;
        }

        foreach (self::LOCAL_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }

        return false;
    }
}
