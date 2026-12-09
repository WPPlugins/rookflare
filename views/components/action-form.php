<?php

/**
 * One button that posts a nonce-protected admin action.
 *
 * @var array{action: \Rookflare\Admin\ActionEnum, label: string, class: string} $props
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}
?>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="<?php echo esc_attr($props['action']->value); ?>">
    <?php wp_nonce_field($props['action']->value); ?>
    <button type="submit" class="<?php echo esc_attr($props['class']); ?>"><?php echo esc_html($props['label']); ?></button>
</form>
