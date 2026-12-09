<?php

declare(strict_types=1);

namespace Rookflare\Admin;

use Rookflare\Admin\ViewModel\ConnectionForm;
use Rookflare\Admin\ViewModel\Notice;
use Rookflare\Admin\ViewModel\SettingsScreen;
use Rookflare\Admin\ViewModel\StatusCard;
use Rookflare\Api\Endpoint;
use Rookflare\Connection\ConnectionOutcome;
use Rookflare\Connection\ConnectionService;
use Rookflare\Storage\CheckResultRepository;
use Rookflare\Storage\PendingUpdatesRepository;
use Rookflare\Storage\TokenRepository;
use Rookflare\Storage\TriggerRepository;
use Rookflare\Support\ClockInterface;
use Rookflare\Support\HookableInterface;
use Rookflare\Updates\Scheduler;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Settings → Rookflare: the menu entry, its stylesheet and the screen itself.
 */
final class SettingsPage implements HookableInterface
{
    public const SLUG = 'rookflare';
    public const CAPABILITY = 'manage_options';

    private ?string $hookSuffix = null;

    public function __construct(
        private readonly TokenRepository $tokens,
        private readonly TriggerRepository $triggers,
        private readonly CheckResultRepository $results,
        private readonly PendingUpdatesRepository $pending,
        private readonly Scheduler $scheduler,
        private readonly ConnectionService $connection,
        private readonly Endpoint $endpoint,
        private readonly ClockInterface $clock,
    ) {
    }

    public static function url(): string
    {
        return admin_url('options-general.php?page=' . self::SLUG);
    }

    public function register(): void
    {
        add_action('admin_menu', [$this, 'addMenu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        add_filter('plugin_action_links_' . plugin_basename(ROOKFLARE_FILE), [$this, 'addActionLinks']);
        add_filter('removable_query_args', [$this, 'addRemovableQueryArgs']);
    }

    /**
     * WordPress removes these from the address bar after the notice shows, so a reload or bookmark never shows it again.
     *
     * @param list<string> $args
     * @return list<string>
     */
    public function addRemovableQueryArgs(array $args): array
    {
        return [...$args, OutcomeQuery::OUTCOME_ARG, OutcomeQuery::ANSWER_ARG];
    }

    public function addMenu(): void
    {
        $hookSuffix = add_options_page(
            __('Rookflare', 'rookflare'),
            __('Rookflare', 'rookflare'),
            self::CAPABILITY,
            self::SLUG,
            [$this, 'render'],
        );

        if (is_string($hookSuffix)) {
            $this->hookSuffix = $hookSuffix;
            add_action('load-' . $hookSuffix, [$this, 'load']);
        }
    }

    /**
     * Runs before the screen prints: puts a lost cron event back while updates wait and reads the latest check
     * again when it is old, so rendering only reads.
     */
    public function load(): void
    {
        $this->scheduler->resume($this->pending->get(), $this->results->lastResult()?->retryAt, $this->clock->now());
        $this->connection->refresh();
    }

    public function enqueueAssets(string $hookSuffix): void
    {
        if ($this->hookSuffix === null || $hookSuffix !== $this->hookSuffix) {
            return;
        }

        wp_enqueue_style('rookflare-admin', plugins_url('assets/admin.css', ROOKFLARE_FILE), [], ROOKFLARE_VERSION);
    }

    /**
     * @param array<array-key, string> $links
     * @return array<array-key, string>
     */
    public function addActionLinks(array $links): array
    {
        $settings = sprintf('<a href="%s">%s</a>', esc_url(self::url()), esc_html__('Settings', 'rookflare'));

        return ['settings' => $settings] + $links;
    }

    public function render(): void
    {
        if (!current_user_can(self::CAPABILITY)) {
            return;
        }

        View::render('settings', ['screen' => $this->screen(OutcomeQuery::fromRequest())]);
    }

    public function screen(?ConnectionOutcome $outcome): SettingsScreen
    {
        $token = $this->tokens->get();
        $isTokenFromConfig = $this->tokens->isFromConfig();
        $triggers = $this->triggers->get();
        $connection = $this->results->connection();

        return new SettingsScreen(
            $outcome === null ? null : Notice::of($outcome, $connection?->websiteName),
            $this->endpoint->isDefault() ? null : Notice::customEndpoint($this->endpoint->url),
            new ConnectionForm($token, $isTokenFromConfig, $triggers),
            StatusCard::make(
                hasToken: $token !== null,
                isTokenFromConfig: $isTokenFromConfig,
                hasTriggers: $triggers !== [],
                connection: $connection,
                lastResult: $this->results->lastResult(),
                pending: $this->pending->get(),
                nextRun: $this->scheduler->nextRun(),
                now: $this->clock->now(),
            ),
        );
    }
}
