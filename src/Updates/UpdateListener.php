<?php

declare(strict_types=1);

namespace Rookflare\Updates;

use Rookflare\Storage\PendingUpdatesRepository;
use Rookflare\Storage\TokenRepository;
use Rookflare\Storage\TriggerRepository;
use Rookflare\Support\ClockInterface;
use Rookflare\Support\HookableInterface;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Records finished updates and schedules one check for them. Nothing is sent while the upgrader runs.
 */
final class UpdateListener implements HookableInterface
{
    public function __construct(
        private readonly TokenRepository $tokens,
        private readonly TriggerRepository $triggers,
        private readonly PendingUpdatesRepository $pending,
        private readonly Scheduler $scheduler,
        private readonly ClockInterface $clock,
    ) {
    }

    public function register(): void
    {
        add_action('upgrader_process_complete', [$this, 'handle'], 20, 2);
    }

    /**
     * @param mixed $upgrader WP_Upgrader, unused
     * @param mixed $options the upgrader's hook_extra
     */
    public function handle(mixed $upgrader, mixed $options): void
    {
        if (!is_array($options) || ($options['action'] ?? null) !== 'update' || $this->tokens->get() === null) {
            return;
        }

        $type = UpdateTypeEnum::tryFrom(is_string($options['type'] ?? null) ? $options['type'] : '');

        if ($type === null || !$this->triggers->isEnabled($type)) {
            return;
        }

        $slugs = self::slugsOf($type, $options);

        if ($slugs === []) {
            return;
        }

        $now = $this->clock->now();
        $pending = $this->pending->get();
        $waitingRetryAt = $pending->isRetry ? $this->scheduler->nextRun() : null;

        foreach ($slugs as $slug) {
            $pending = $pending->with($type, $slug, $now);
        }

        $this->pending->save($pending);
        $this->scheduler->scheduleAfterUpdate($pending, $now, $waitingRetryAt);
    }

    /**
     * Bulk updates list "plugins"/"themes", single ones "plugin"/"theme"; core has no slug.
     *
     * @param array<mixed> $options
     * @return list<string>
     */
    private static function slugsOf(UpdateTypeEnum $type, array $options): array
    {
        if ($type === UpdateTypeEnum::Core) {
            return ['wordpress'];
        }

        $key = $type->value;
        $values = $options[$key . 's'] ?? ($options[$key] ?? []);

        return array_values(array_unique(array_filter(
            is_array($values) ? $values : [$values],
            static fn (mixed $value): bool => is_string($value) && $value !== '',
        )));
    }
}
