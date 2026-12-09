<?php

declare(strict_types=1);

namespace Rookflare\Admin;

use Rookflare\Storage\TokenRepository;
use Rookflare\Support\HookableInterface;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Asks admins to add the token, on the Plugins screen only, until the site is connected or the notice is dismissed.
 */
final class SetupNotice implements HookableInterface
{
    public const DISMISSED_META = 'rookflare_setup_dismissed';

    public function __construct(private readonly TokenRepository $tokens)
    {
    }

    public function register(): void
    {
        add_action('admin_notices', [$this, 'render']);
        add_action(ActionEnum::DismissSetup->hook(), [$this, 'handleDismiss']);
    }

    public function isVisible(): bool
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;

        return $screen !== null
            && $screen->id === 'plugins'
            && current_user_can(SettingsPage::CAPABILITY)
            && $this->tokens->get() === null
            && get_user_meta(get_current_user_id(), self::DISMISSED_META, true) !== '1';
    }

    public function render(): void
    {
        if (!$this->isVisible()) {
            return;
        }

        View::render('components/setup-notice', [
            'settingsUrl' => SettingsPage::url(),
            'dismissUrl' => wp_nonce_url(
                admin_url('admin-post.php?action=' . ActionEnum::DismissSetup->value),
                ActionEnum::DismissSetup->value,
            ),
        ]);
    }

    public function handleDismiss(): void
    {
        if (!current_user_can(SettingsPage::CAPABILITY)) {
            wp_die(esc_html__('You are not allowed to do this.', 'rookflare'), '', ['response' => 403]);
        }

        check_admin_referer(ActionEnum::DismissSetup->value);
        update_user_meta(get_current_user_id(), self::DISMISSED_META, '1');
        wp_safe_redirect(admin_url('plugins.php'));

        exit;
    }
}
