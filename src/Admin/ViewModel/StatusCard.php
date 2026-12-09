<?php

declare(strict_types=1);

namespace Rookflare\Admin\ViewModel;

use Rookflare\Admin\View;
use Rookflare\Api\CheckResult;
use Rookflare\Api\CheckStatusEnum;
use Rookflare\Api\LatestScan;
use Rookflare\Api\ScanStatusEnum;
use Rookflare\Updates\PendingUpdates;
use Rookflare\Updates\ReferenceBuilder;
use Rookflare\Updates\Scheduler;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Everything the status card shows, decided here so the template only prints it.
 */
final class StatusCard
{
    public const SIGNUP_URL = 'https://app.rookflare.com/register/?ref=wp-plugin';

    private const PART_SEPARATOR = ' · ';
    private const LIVE_ANSWER_SECONDS = 15 * MINUTE_IN_SECONDS;

    /**
     * @param list<Fact> $facts
     */
    private function __construct(
        public readonly bool $hasToken,
        public readonly bool $isTokenFromConfig,
        public readonly ToneEnum $statusTone,
        public readonly string $statusText,
        public readonly ?string $hostname,
        public readonly array $facts,
        public readonly ?string $resultsUrl,
        public readonly string $setupText,
        public readonly bool $showsSignup,
    ) {
    }

    public static function make(
        bool $hasToken,
        bool $isTokenFromConfig,
        bool $hasTriggers,
        ?CheckResult $connection,
        ?CheckResult $lastResult,
        PendingUpdates $pending,
        ?int $nextRun,
        int $now,
    ): self {
        if (!$hasToken) {
            return $isTokenFromConfig ? self::invalidConfigToken() : self::notConnected();
        }

        $isConnected = $connection !== null && $connection->status->isSuccess();

        return new self(
            true,
            $isTokenFromConfig,
            self::statusTone($connection, $isConnected),
            self::statusText($connection, $isConnected),
            $isConnected ? $connection->hostname : null,
            self::facts($connection, $isConnected ? $connection->latestScan : null, $lastResult, $pending, $nextRun, $hasTriggers, $now),
            $lastResult->resultsUrl ?? $connection->resultsUrl ?? null,
            '',
            false,
        );
    }

    private static function notConnected(): self
    {
        return new self(
            false,
            false,
            ToneEnum::Muted,
            __('Not connected', 'rookflare'),
            null,
            [],
            null,
            __('Paste this website’s deploy token from Rookflare: open the website, then Settings, then Scan after deploy.', 'rookflare'),
            true,
        );
    }

    private static function invalidConfigToken(): self
    {
        return new self(
            false,
            true,
            ToneEnum::Critical,
            __('The token in wp-config.php is not valid', 'rookflare'),
            null,
            [],
            null,
            __(
                'ROOKFLARE_DEPLOY_TOKEN in wp-config.php is not a valid deploy token. Copy it again from Rookflare and fix it there.',
                'rookflare',
            ),
            false,
        );
    }

    private static function statusTone(?CheckResult $connection, bool $isConnected): ToneEnum
    {
        if ($connection === null) {
            return ToneEnum::Muted;
        }

        return $isConnected ? ToneEnum::Ok : ToneEnum::Critical;
    }

    private static function statusText(?CheckResult $connection, bool $isConnected): string
    {
        if ($connection === null) {
            return __('Token saved, not confirmed yet', 'rookflare');
        }

        if ($isConnected && $connection->websiteName !== null) {
            /* translators: %s: website name in Rookflare */
            return sprintf(__('Connected to %s', 'rookflare'), $connection->websiteName);
        }

        return $connection->status->message();
    }

    /**
     * The questions people ask, in their order: what was checked last, did a page break, what Rookflare said,
     * what happens next and how many checks are left today. The details of a result live in Rookflare.
     *
     * @return list<Fact>
     */
    private static function facts(
        ?CheckResult $connection,
        ?LatestScan $latestScan,
        ?CheckResult $lastResult,
        PendingUpdates $pending,
        ?int $nextRun,
        bool $hasTriggers,
        int $now,
    ): array {
        $facts = [new Fact(__('Last check', 'rookflare'), self::lastCheckText($lastResult))];

        if ($latestScan !== null) {
            $facts[] = self::latestResultFact($latestScan, $connection->checkedAt ?? $now, $now);
        }

        if ($lastResult !== null && !self::isToldByLatestResult($lastResult, $latestScan)) {
            $facts[] = new Fact(
                __('Rookflare said', 'rookflare'),
                $lastResult->status->message(),
                $lastResult->status->isSuccess() ? null : ToneEnum::Warning,
            );
        }

        $facts[] = new Fact(__('Next check', 'rookflare'), self::nextCheckText($lastResult, $pending, $nextRun, $hasTriggers));

        $quota = $connection?->quota;

        if ($quota !== null) {
            $facts[] = new Fact(
                __('Checks left today', 'rookflare'),
                sprintf(
                    /* translators: 1: checks left today, 2: daily checks of the plan */
                    __('%1$d of %2$d', 'rookflare'),
                    $quota->leftOn($connection->checkedAt, $now),
                    $quota->perDay,
                ),
            );
        }

        return $facts;
    }

    /**
     * Once the check a request started or joined has finished, "Latest result" tells how it went, and "Rookflare
     * said" would still promise a result in a few minutes.
     */
    private static function isToldByLatestResult(CheckResult $lastResult, ?LatestScan $latestScan): bool
    {
        return $lastResult->status->isSuccess()
            && $latestScan !== null
            && !$latestScan->status->isActive()
            && $lastResult->latestScan?->id === $latestScan->id;
    }

    private static function lastCheckText(?CheckResult $result): string
    {
        if ($result === null) {
            return __('None yet', 'rookflare');
        }

        $when = View::dateTime($result->checkedAt);

        if ($result->reference !== null && ReferenceBuilder::isManual($result->reference)) {
            /* translators: %s: date and time */
            return sprintf(__('%s, from Check now', 'rookflare'), $when);
        }

        $updates = $result->reference === null ? null : ReferenceBuilder::describe($result->reference);

        if ($updates === null) {
            return $when;
        }

        /* translators: 1: date and time, 2: updated items such as "woocommerce 9.4.1" */
        return sprintf(__('%1$s, after updating %2$s', 'rookflare'), $when, $updates);
    }

    private static function latestResultFact(LatestScan $scan, int $answeredAt, int $now): Fact
    {
        $label = __('Latest result', 'rookflare');

        if ($scan->status->isActive()) {
            return new Fact($label, self::activeText($scan, $answeredAt, $now), ToneEnum::Muted);
        }

        if ($scan->status !== ScanStatusEnum::Completed) {
            return new Fact(
                $label,
                sprintf(
                    /* translators: %s: date and time */
                    __('The check stopped before it finished (%s). Open Rookflare to see why.', 'rookflare'),
                    View::dateTime($scan->finishedAt ?? $scan->queuedAt),
                ),
                ToneEnum::Warning,
            );
        }

        if (!$scan->hasFindings() && $scan->pagesChecked === 0) {
            return new Fact(
                $label,
                __('The check finished, but no page was checked. Open Rookflare to see why.', 'rookflare'),
                ToneEnum::Warning,
            );
        }

        if (!$scan->hasFindings()) {
            $text = self::pages(
                /* translators: %d: number of pages */
                _n('No problems on %d page', 'No problems on %d pages', $scan->pagesChecked, 'rookflare'),
                $scan->pagesChecked,
            );

            return new Fact($label, self::withFinishTime($text, $scan->finishedAt), ToneEnum::Ok);
        }

        $parts = array_filter([
            self::pages(
                /* translators: %d: number of pages */
                _n('%d page has problems', '%d pages have problems', $scan->pagesWithProblems, 'rookflare'),
                $scan->pagesWithProblems,
            ),
            /* translators: %d: number of pages */
            self::pages(_n('%d page needs review', '%d pages need review', $scan->pagesToReview, 'rookflare'), $scan->pagesToReview),
            self::pages(
                /* translators: %d: number of pages */
                _n('%d page could not be checked', '%d pages could not be checked', $scan->pagesNotChecked, 'rookflare'),
                $scan->pagesNotChecked,
            ),
        ]);

        return new Fact(
            $label,
            self::withFinishTime(implode(self::PART_SEPARATOR, $parts), $scan->finishedAt),
            $scan->pagesWithProblems > 0 ? ToneEnum::Critical : ToneEnum::Warning,
        );
    }

    /**
     * A running check read long ago may have finished since, so its age is shown instead of "now".
     */
    private static function activeText(LatestScan $scan, int $answeredAt, int $now): string
    {
        if ($now - $answeredAt > self::LIVE_ANSWER_SECONDS) {
            /* translators: %s: date and time */
            return sprintf(__('Was running when last read at %s', 'rookflare'), View::dateTime($answeredAt));
        }

        if ($scan->status === ScanStatusEnum::Queued) {
            /* translators: %s: date and time */
            return sprintf(__('Waiting to start, queued %s', 'rookflare'), View::dateTime($scan->queuedAt));
        }

        /* translators: %s: date and time */
        return sprintf(__('Running now, started %s', 'rookflare'), View::dateTime($scan->queuedAt));
    }

    private static function pages(string $format, int $count): string
    {
        return $count > 0 ? sprintf($format, $count) : '';
    }

    private static function withFinishTime(string $text, ?int $finishedAt): string
    {
        if ($finishedAt === null) {
            return $text;
        }

        /* translators: 1: result such as "No problems on 12 pages", 2: date and time */
        return sprintf(__('%1$s (finished %2$s)', 'rookflare'), $text, View::dateTime($finishedAt));
    }

    private static function nextCheckText(?CheckResult $lastResult, PendingUpdates $pending, ?int $nextRun, bool $hasTriggers): string
    {
        if ($nextRun !== null && $lastResult?->status->canRetryLater() === true && $pending->isRetry) {
            /* translators: %s: date and time */
            return sprintf(__('Trying again at %s', 'rookflare'), View::dateTime($nextRun));
        }

        if ($nextRun !== null && !$pending->isEmpty()) {
            return sprintf(
                /* translators: 1: date and time, 2: number of updates */
                _n('%1$s, for %2$d update', '%1$s, for %2$d updates', $pending->count(), 'rookflare'),
                View::dateTime($nextRun),
                $pending->count(),
            );
        }

        if (!$hasTriggers) {
            return __('None: tick at least one kind of update under Check after', 'rookflare');
        }

        $minutes = intdiv(Scheduler::QUIET_SECONDS, MINUTE_IN_SECONDS);

        /* translators: %d: minutes */
        return sprintf(_n('%d minute after the next update', '%d minutes after the next update', $minutes, 'rookflare'), $minutes);
    }
}
