<?php

/**
 * @var array{tone: \Rookflare\Admin\ViewModel\ToneEnum} $props
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}
?>
<span class="rookflare-dot rookflare-dot--<?php echo esc_attr($props['tone']->value); ?>" aria-hidden="true"></span>
