<?php

/**
 * @var array{message: string, type: 'success'|'error'|'warning'|'info'} $props
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="notice notice-<?php echo esc_attr($props['type']); ?>">
    <p><?php echo esc_html($props['message']); ?></p>
</div>
