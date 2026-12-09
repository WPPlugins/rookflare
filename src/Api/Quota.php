<?php

declare(strict_types=1);

namespace Rookflare\Api;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The on-demand checks of the account today: checks started by updates, Check now and Scan now in Rookflare.
 */
final class Quota
{
    public function __construct(public readonly int $usedToday, public readonly int $perDay)
    {
    }

    public static function tryFrom(mixed $usedToday, mixed $perDay): ?self
    {
        return is_int($usedToday) && is_int($perDay) && $usedToday >= 0 && $perDay >= 0 ? new self($usedToday, $perDay) : null;
    }

    /**
     * Rookflare counts checks per UTC day, so an answer from an earlier day says nothing about today's use.
     */
    public function leftOn(int $answeredAt, int $now): int
    {
        if (gmdate('Y-m-d', $answeredAt) !== gmdate('Y-m-d', $now)) {
            return $this->perDay;
        }

        return max(0, $this->perDay - $this->usedToday);
    }
}
