<?php

declare(strict_types=1);

namespace Rookflare\Api;

use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Turns a deploy hook answer into a CheckResult. Everything taken from the body is treated as untrusted.
 */
final class ResponseParser
{
    private const NAME_MAX_LENGTH = 200;
    private const HOSTNAME_PATTERN = '/^[a-z0-9.-]{1,253}$/i';
    private const MIN_RETRY_AFTER_SECONDS = 60;
    private const MAX_RETRY_AFTER_SECONDS = DAY_IN_SECONDS;

    public function __construct(private readonly Endpoint $endpoint)
    {
    }

    /**
     * @param array<mixed>|WP_Error $response
     */
    public function parse(array|WP_Error $response, int $now): CheckResult
    {
        if (is_wp_error($response)) {
            return new CheckResult(CheckStatusEnum::Unreachable, $now);
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        $json = json_decode(wp_remote_retrieve_body($response), true);
        $body = is_array($json) ? $json : [];
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];

        return match (true) {
            $code === 200, $code === 202 => $this->success($code, $data, $now),
            $code === 401, $code === 404 => new CheckResult(CheckStatusEnum::InvalidToken, $now),
            $code === 402 => self::paymentRequired($body, $data, $now),
            $code === 409 => new CheckResult(
                ($data['reason'] ?? null) === 'paused' ? CheckStatusEnum::Paused : CheckStatusEnum::Unexpected,
                $now,
            ),
            $code === 429 => new CheckResult(
                CheckStatusEnum::RateLimited,
                $now,
                retryAt: $now + self::retryAfter($response),
            ),
            $code >= 500 => new CheckResult(CheckStatusEnum::Unreachable, $now),
            default => new CheckResult(CheckStatusEnum::Unexpected, $now),
        };
    }

    /**
     * @param array<mixed> $response
     */
    private static function retryAfter(array $response): int
    {
        $seconds = (int) wp_remote_retrieve_header($response, 'retry-after');

        return min(self::MAX_RETRY_AFTER_SECONDS, max(self::MIN_RETRY_AFTER_SECONDS, $seconds));
    }

    /**
     * @param array<mixed> $data
     */
    private function success(int $code, array $data, int $now): CheckResult
    {
        $website = is_array($data['website'] ?? null) ? $data['website'] : [];
        $name = is_string($website['name'] ?? null) ? sanitize_text_field($website['name']) : '';
        $hostname = is_string($website['hostname'] ?? null) ? $website['hostname'] : '';
        $resultsUrl = is_string($data['results_url'] ?? null) ? $data['results_url'] : '';

        $status = match (true) {
            $code === 200 => CheckStatusEnum::Connected,
            ($data['created'] ?? null) === false => CheckStatusEnum::Joined,
            default => CheckStatusEnum::Started,
        };

        return new CheckResult(
            $status,
            $now,
            null,
            $name === '' ? null : mb_substr($name, 0, self::NAME_MAX_LENGTH),
            preg_match(self::HOSTNAME_PATTERN, $hostname) === 1 ? strtolower($hostname) : null,
            $resultsUrl !== '' && $this->endpoint->isTrustedLink($resultsUrl) ? $resultsUrl : null,
            Quota::tryFrom($data['on_demand_scans_today'] ?? null, $data['on_demand_scans_per_day'] ?? null),
            latestScan: LatestScan::tryFrom($data['latest_scan'] ?? null),
        );
    }

    /**
     * @param array<mixed> $body
     * @param array<mixed> $data
     */
    private static function paymentRequired(array $body, array $data, int $now): CheckResult
    {
        if (($body['code'] ?? null) !== 'PLAN_LIMIT_EXCEEDED') {
            return new CheckResult(CheckStatusEnum::NoPlan, $now);
        }

        $retryAt = is_string($data['retry_at'] ?? null) ? strtotime($data['retry_at']) : false;

        return new CheckResult(
            CheckStatusEnum::LimitReached,
            $now,
            retryAt: is_int($retryAt) && $retryAt > $now ? $retryAt : null,
        );
    }
}
