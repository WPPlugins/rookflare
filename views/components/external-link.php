<?php

/**
 * Link that opens in a new tab and says so to screen readers.
 *
 * @var array{url: string, label: string, class?: string, arrow?: bool} $props
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

$rookflare_arrow = ($props['arrow'] ?? false) ? ' ↗' : '';
?>
<a class="<?php echo esc_attr($props['class'] ?? ''); ?>" href="<?php echo esc_url($props['url']); ?>" target="_blank" rel="noopener noreferrer"><?php
    echo esc_html($props['label']);
?><span aria-hidden="true"><?php echo esc_html($rookflare_arrow); ?></span><span class="screen-reader-text"> <?php
    esc_html_e('(opens in a new tab)', 'rookflare');
?></span></a>
