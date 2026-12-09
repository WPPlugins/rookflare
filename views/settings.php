<?php

/**
 * Settings screen layout.
 *
 * @var array{screen: \Rookflare\Admin\ViewModel\SettingsScreen} $props
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

use Rookflare\Admin\View;

$rookflare_screen = $props['screen'];
?>
<div class="wrap rookflare">
    <h1><?php esc_html_e('Rookflare', 'rookflare'); ?></h1>
    <p class="rookflare-lead"><?php esc_html_e('Checks your site after every update: Rookflare compares your pages with the version you approved and alerts you when something breaks.', 'rookflare'); ?></p>

    <?php
    foreach ($rookflare_screen->notices() as $rookflare_notice) {
        View::render('components/notice', ['message' => $rookflare_notice->message, 'type' => $rookflare_notice->type]);
    }
    ?>

    <div class="rookflare-layout">
        <div class="rookflare-main">
            <?php View::render('components/connection-form', ['form' => $rookflare_screen->form]); ?>
        </div>
        <?php View::render('components/status-card', ['card' => $rookflare_screen->card]); ?>
    </div>
</div>
