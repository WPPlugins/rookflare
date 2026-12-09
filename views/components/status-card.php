<?php

/**
 * Status card: the connection, the last and next check, and the actions.
 *
 * @var array{card: \Rookflare\Admin\ViewModel\StatusCard} $props
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

use Rookflare\Admin\ActionEnum;
use Rookflare\Admin\View;
use Rookflare\Admin\ViewModel\StatusCard;

$rookflare_card = $props['card'];
?>
<aside class="rookflare-card" aria-labelledby="rookflare-card-title">
    <div class="rookflare-card__head">
        <?php View::render('components/logo-mark'); ?>
        <h2 id="rookflare-card-title" class="rookflare-card__title"><?php esc_html_e('Status', 'rookflare'); ?></h2>
    </div>

    <p class="rookflare-status">
        <?php View::render('components/status-dot', ['tone' => $rookflare_card->statusTone]); ?>
        <?php echo esc_html($rookflare_card->statusText); ?>
    </p>
    <?php if ($rookflare_card->hostname !== null) : ?>
        <p class="rookflare-muted"><?php echo esc_html($rookflare_card->hostname); ?></p>
    <?php endif; ?>

    <?php if (!$rookflare_card->hasToken) : ?>
        <p><?php echo esc_html($rookflare_card->setupText); ?></p>
        <?php if ($rookflare_card->showsSignup) : ?>
            <p>
                <?php View::render('components/external-link', ['url' => StatusCard::SIGNUP_URL, 'label' => __('No account yet? Start a free trial', 'rookflare'), 'class' => 'button']); ?>
            </p>
        <?php endif; ?>
    <?php else : ?>
        <?php View::render('components/fact-list', ['facts' => $rookflare_card->facts]); ?>

        <?php if ($rookflare_card->resultsUrl !== null) : ?>
            <p>
                <?php View::render('components/external-link', ['url' => $rookflare_card->resultsUrl, 'label' => __('See the result in Rookflare', 'rookflare'), 'class' => 'rookflare-link', 'arrow' => true]); ?>
            </p>
        <?php endif; ?>

        <div class="rookflare-actions">
            <?php
            View::render('components/action-form', ['action' => ActionEnum::Test, 'label' => __('Test connection', 'rookflare'), 'class' => 'button']);
            View::render('components/action-form', ['action' => ActionEnum::CheckNow, 'label' => __('Check now', 'rookflare'), 'class' => 'button button-primary']);

            if (!$rookflare_card->isTokenFromConfig) {
                View::render('components/action-form', ['action' => ActionEnum::Disconnect, 'label' => __('Disconnect', 'rookflare'), 'class' => 'button-link rookflare-disconnect']);
            }
            ?>
        </div>
        <p class="rookflare-muted"><?php esc_html_e('Test connection only checks the token and uses no check. Check now checks the site right away and uses one of today’s checks, the same ones as Scan now in Rookflare.', 'rookflare'); ?></p>
    <?php endif; ?>
</aside>
