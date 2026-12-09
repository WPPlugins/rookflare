<?php

declare(strict_types=1);

namespace Rookflare\Admin;

use Rookflare\Connection\ConnectionOutcome;
use Rookflare\Connection\ConnectionService;
use Rookflare\Support\HookableInterface;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The settings screen's form posts (admin-post.php). Each handler checks the capability and its nonce (inline,
 * where WordPress's checks look for it), reads its input, runs one ConnectionService use case and redirects back
 * with its outcome.
 */
final class SettingsActions implements HookableInterface
{
    public function __construct(private readonly ConnectionService $connection)
    {
    }

    public function register(): void
    {
        add_action(ActionEnum::Save->hook(), [$this, 'handleSave']);
        add_action(ActionEnum::Test->hook(), [$this, 'handleTest']);
        add_action(ActionEnum::CheckNow->hook(), [$this, 'handleCheckNow']);
        add_action(ActionEnum::Disconnect->hook(), [$this, 'handleDisconnect']);
    }

    public function handleSave(): void
    {
        self::authorize();
        check_admin_referer(ActionEnum::Save->value);

        $triggers = isset($_POST['rookflare_triggers']) ? map_deep(wp_unslash($_POST['rookflare_triggers']), 'sanitize_key') : [];
        $token = isset($_POST['rookflare_token']) && is_string($_POST['rookflare_token'])
            ? sanitize_text_field(wp_unslash($_POST['rookflare_token']))
            : '';

        self::redirect($this->connection->save(self::strings($triggers), $token));
    }

    public function handleTest(): void
    {
        self::authorize();
        check_admin_referer(ActionEnum::Test->value);

        self::redirect($this->connection->test());
    }

    public function handleCheckNow(): void
    {
        self::authorize();
        check_admin_referer(ActionEnum::CheckNow->value);

        self::redirect($this->connection->checkNow());
    }

    public function handleDisconnect(): void
    {
        self::authorize();
        check_admin_referer(ActionEnum::Disconnect->value);

        self::redirect($this->connection->disconnect());
    }

    private static function authorize(): void
    {
        if (!current_user_can(SettingsPage::CAPABILITY)) {
            wp_die(esc_html__('You are not allowed to change Rookflare settings.', 'rookflare'), '', ['response' => 403]);
        }
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $values): array
    {
        return is_array($values) ? array_values(array_filter($values, 'is_string')) : [];
    }

    private static function redirect(ConnectionOutcome $outcome): never
    {
        wp_safe_redirect(add_query_arg(OutcomeQuery::args($outcome), SettingsPage::url()));

        exit;
    }
}
