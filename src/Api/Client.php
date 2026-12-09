<?php

declare(strict_types=1);

namespace Rookflare\Api;

use Rookflare\Support\ClockInterface;
use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Talks to the Rookflare deploy hook: GET checks the token and reads the latest check, POST starts a check.
 */
final class Client
{
    public const SOURCE = 'wordpress_plugin';

    private const TIMEOUT_SECONDS = 15;

    public function __construct(
        private readonly Endpoint $endpoint,
        private readonly ResponseParser $parser,
        private readonly ClockInterface $clock,
    ) {
    }

    public function verify(DeployToken $token, int $timeoutSeconds = self::TIMEOUT_SECONDS): CheckResult
    {
        return $this->parser->parse($this->send('GET', $token, null, $timeoutSeconds), $this->clock->now());
    }

    public function trigger(DeployToken $token, string $reference): CheckResult
    {
        $body = wp_json_encode(['ref' => $reference]);

        return $this->parser
            ->parse($this->send('POST', $token, is_string($body) ? $body : null, self::TIMEOUT_SECONDS), $this->clock->now())
            ->withReference($reference);
    }

    /**
     * @return array<mixed>|WP_Error
     */
    private function send(string $method, DeployToken $token, ?string $body, int $timeoutSeconds): array|WP_Error
    {
        $args = [
            'method' => $method,
            'headers' => [
                'Authorization' => 'Bearer ' . $token->value,
                'Accept' => 'application/json',
                'X-Rookflare-Source' => self::SOURCE,
            ],
            'timeout' => $timeoutSeconds,
            'redirection' => 0,
            'user-agent' => sprintf('Rookflare-WordPress/%s; WordPress/%s', ROOKFLARE_VERSION, get_bloginfo('version')),
        ];

        if ($body !== null) {
            $args['headers']['Content-Type'] = 'application/json';
            $args['body'] = $body;
        }

        return wp_remote_request($this->endpoint->url, $args);
    }
}
