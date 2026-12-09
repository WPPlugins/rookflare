<?php

/**
 * @var array{facts: list<\Rookflare\Admin\ViewModel\Fact>} $props
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

use Rookflare\Admin\View;
?>
<dl class="rookflare-facts">
    <?php foreach ($props['facts'] as $rookflare_fact) : ?>
        <dt><?php echo esc_html($rookflare_fact->label); ?></dt>
        <dd>
            <?php
            if ($rookflare_fact->tone !== null) {
                View::render('components/status-dot', ['tone' => $rookflare_fact->tone]);
            }

            echo esc_html($rookflare_fact->value);
            ?>
        </dd>
    <?php endforeach; ?>
</dl>
