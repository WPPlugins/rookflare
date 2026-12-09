<?php

declare(strict_types=1);

namespace Rookflare\Updates;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Keeps one cron event at a time: a burst of updates becomes one check once it has been quiet for a while.
 */
final class Scheduler
{
    public const HOOK = 'rookflare_send_check';

    public const QUIET_SECONDS = 15 * MINUTE_IN_SECONDS;
    public const MAX_WAIT_SECONDS = HOUR_IN_SECONDS;
    public const RETRY_FALLBACK_SECONDS = HOUR_IN_SECONDS;
    public const RETRY_JITTER_MIN_SECONDS = 30;
    public const RETRY_JITTER_MAX_SECONDS = 5 * MINUTE_IN_SECONDS;

    /**
     * An update that arrives while a retry waits for Rookflare's limit to reset is sent with it, not before it.
     */
    public function scheduleAfterUpdate(PendingUpdates $pending, int $now, ?int $waitingRetryAt = null): void
    {
        $firstSeenAt = $pending->firstSeenAt ?? $now;
        $at = min($now + self::QUIET_SECONDS, $firstSeenAt + self::MAX_WAIT_SECONDS);

        $this->scheduleAt($waitingRetryAt === null ? $at : max($at, $waitingRetryAt));
    }

    /**
     * Jitter keeps sites that hit the same daily limit from all retrying at the same second.
     */
    public function scheduleRetry(?int $retryAt, int $now): void
    {
        $at = $retryAt !== null && $retryAt > $now ? $retryAt : $now + self::RETRY_FALLBACK_SECONDS;

        $this->scheduleAt($at + wp_rand(self::RETRY_JITTER_MIN_SECONDS, self::RETRY_JITTER_MAX_SECONDS));
    }

    /**
     * Puts the event back when updates are waiting but cron lost it (a cleared cron array, a failed save).
     * A waiting retry goes back to the time Rookflare named, so the one retry is not spent before the limit resets.
     */
    public function resume(PendingUpdates $pending, ?int $retryAt, int $now): void
    {
        if ($pending->isEmpty() || $this->nextRun() !== null) {
            return;
        }

        if ($pending->isRetry) {
            $this->scheduleRetry($retryAt, $now);

            return;
        }

        $this->scheduleAfterUpdate($pending, $now);
    }

    public function nextRun(): ?int
    {
        $next = wp_next_scheduled(self::HOOK);

        return is_int($next) ? $next : null;
    }

    public function clear(): void
    {
        wp_clear_scheduled_hook(self::HOOK);
    }

    private function scheduleAt(int $timestamp): void
    {
        $this->clear();
        wp_schedule_single_event($timestamp, self::HOOK);
    }
}
