<?php

/**
 * @var array{settingsUrl: string, dismissUrl: string} $props
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="notice notice-info">
    <p>
        <?php esc_html_e('Rookflare is installed. Connect this site to Rookflare so updates start a check.', 'rookflare'); ?>
        <a href="<?php echo esc_url($props['settingsUrl']); ?>"><?php esc_html_e('Open settings', 'rookflare'); ?></a>
        ·
        <a href="<?php echo esc_url($props['dismissUrl']); ?>"><?php esc_html_e('Dismiss', 'rookflare'); ?></a>
    </p>
</div>
