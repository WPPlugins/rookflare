<?php

declare(strict_types=1);

namespace Rookflare\Admin;

use Rookflare\Api\CheckStatusEnum;
use Rookflare\Connection\ConnectionOutcome;
use Rookflare\Connection\ConnectionOutcomeEnum;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The outcome of a form post, carried to the settings screen in its redirect. Display flags only: they are matched
 * against the known outcomes and answers and change nothing.
 */
final class OutcomeQuery
{
    public const OUTCOME_ARG = 'rookflare-notice';
    public const ANSWER_ARG = 'rookflare-answer';

    /**
     * @return array<string, string>
     */
    public static function args(ConnectionOutcome $outcome): array
    {
        $args = [self::OUTCOME_ARG => $outcome->type->value];

        if ($outcome->answer !== null) {
            $args[self::ANSWER_ARG] = $outcome->answer->value;
        }

        return $args;
    }

    public static function fromRequest(): ?ConnectionOutcome
    {
        $type = ConnectionOutcomeEnum::tryFrom(self::queryValue(self::OUTCOME_ARG));

        return $type === null ? null : new ConnectionOutcome($type, CheckStatusEnum::tryFrom(self::queryValue(self::ANSWER_ARG)));
    }

    private static function queryValue(string $name): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return isset($_GET[$name]) && is_string($_GET[$name]) ? sanitize_key($_GET[$name]) : '';
    }
}
