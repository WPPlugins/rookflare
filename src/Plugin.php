<?php

declare(strict_types=1);

namespace Rookflare;

use Rookflare\Admin\SettingsActions;
use Rookflare\Admin\SettingsPage;
use Rookflare\Admin\SetupNotice;
use Rookflare\Api\Client;
use Rookflare\Api\Endpoint;
use Rookflare\Api\ResponseParser;
use Rookflare\Connection\ConnectionService;
use Rookflare\Storage\CheckResultRepository;
use Rookflare\Storage\OptionStore;
use Rookflare\Storage\PendingUpdatesRepository;
use Rookflare\Storage\TokenRepository;
use Rookflare\Storage\TriggerRepository;
use Rookflare\Support\HookableInterface;
use Rookflare\Support\SystemClock;
use Rookflare\Updates\CheckSender;
use Rookflare\Updates\Scheduler;
use Rookflare\Updates\UpdateListener;
use Rookflare\Updates\VersionResolver;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Composition root: builds every service once and lets each one attach its own hooks.
 */
final class Plugin
{
    public static function boot(): void
    {
        foreach (self::services(is_admin()) as $service) {
            $service->register();
        }
    }

    /**
     * Stops sending: the event goes, and so do updates still waiting, so a reactivation never sends a stale batch.
     */
    public static function deactivate(): void
    {
        (new Scheduler())->clear();
        (new PendingUpdatesRepository(new OptionStore()))->clear();
    }

    /**
     * Update tracking runs everywhere, because automatic updates happen in cron; the screens only in wp-admin.
     *
     * @return list<HookableInterface>
     */
    public static function services(bool $isAdmin): array
    {
        $clock = new SystemClock();
        $endpoint = Endpoint::fromConfig();
        $client = new Client($endpoint, new ResponseParser($endpoint), $clock);
        $options = new OptionStore();
        $tokens = new TokenRepository($options);
        $triggers = new TriggerRepository($options);
        $results = new CheckResultRepository($options);
        $pending = new PendingUpdatesRepository($options);
        $scheduler = new Scheduler();

        $services = [
            new UpdateListener($tokens, $triggers, $pending, $scheduler, $clock),
            new CheckSender($tokens, $pending, $results, $client, $scheduler, new VersionResolver(), $clock),
        ];

        if ($isAdmin) {
            $connection = new ConnectionService($tokens, $triggers, $results, $pending, $client, $scheduler, $clock);
            $services[] = new SettingsPage($tokens, $triggers, $results, $pending, $scheduler, $connection, $endpoint, $clock);
            $services[] = new SettingsActions($connection);
            $services[] = new SetupNotice($tokens);
        }

        return $services;
    }
}
