<?php

declare(strict_types=1);

namespace Rookflare\Updates;

use Rookflare\Api\Client;
use Rookflare\Storage\CheckResultRepository;
use Rookflare\Storage\PendingUpdatesRepository;
use Rookflare\Storage\TokenRepository;
use Rookflare\Support\ClockInterface;
use Rookflare\Support\HookableInterface;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Cron handler: sends one check for every update collected since the last one.
 */
final class CheckSender implements HookableInterface
{
    public function __construct(
        private readonly TokenRepository $tokens,
        private readonly PendingUpdatesRepository $pending,
        private readonly CheckResultRepository $results,
        private readonly Client $client,
        private readonly Scheduler $scheduler,
        private readonly VersionResolver $versions,
        private readonly ClockInterface $clock,
    ) {
    }

    public function register(): void
    {
        add_action(Scheduler::HOOK, [$this, 'run']);
    }

    public function run(): void
    {
        $token = $this->tokens->get();
        $sent = $this->pending->get();

        if ($token === null || $sent->isEmpty()) {
            $this->pending->clear();

            return;
        }

        $result = $this->client->trigger($token, ReferenceBuilder::build($sent, $this->versions->versionOf(...)));

        $this->results->recordCheck($result);

        $now = $this->clock->now();
        $current = $this->pending->get();

        if ($result->status->canRetryLater() && !$sent->isRetry) {
            $this->pending->save($current->asRetry());
            $this->scheduler->scheduleRetry($result->retryAt, $now);

            return;
        }

        $this->pending->save($current->without($sent, $now));
    }
}
