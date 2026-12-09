<?php

/**
 * Token and "Check after" settings.
 *
 * @var array{form: \Rookflare\Admin\ViewModel\ConnectionForm} $props
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

use Rookflare\Admin\ActionEnum;
use Rookflare\Admin\View;
use Rookflare\Admin\ViewModel\ConnectionForm;

$rookflare_form = $props['form'];
?>
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="<?php echo esc_attr(ActionEnum::Save->value); ?>">
    <?php wp_nonce_field(ActionEnum::Save->value); ?>

    <h2 class="title"><?php esc_html_e('Connection', 'rookflare'); ?></h2>
    <table class="form-table" role="presentation">
        <tr>
            <th scope="row"><label for="rookflare-token"><?php esc_html_e('Deploy token', 'rookflare'); ?></label></th>
            <td>
                <?php if ($rookflare_form->isTokenFromConfig) : ?>
                    <p id="rookflare-token"><?php esc_html_e('Set in wp-config.php with ROOKFLARE_DEPLOY_TOKEN.', 'rookflare'); ?></p>
                <?php else : ?>
                    <input
                        type="password"
                        id="rookflare-token"
                        name="rookflare_token"
                        class="regular-text code"
                        autocomplete="new-password"
                        spellcheck="false"
                        placeholder="<?php echo esc_attr($rookflare_form->hasToken() ? $rookflare_form->tokenHint() : 'pgd_…'); ?>"
                        aria-describedby="rookflare-token-help"
                    >
                    <p class="description" id="rookflare-token-help">
                        <?php
                        echo esc_html(
                            $rookflare_form->hasToken()
                                ? __('A token is saved. Paste a new one only to replace it.', 'rookflare')
                                : __('In Rookflare, open the website, then the Settings tab, and create a deploy hook under Scan after deploy. Copy the token here.', 'rookflare')
                        );
                        echo ' ';
                        View::render('components/external-link', ['url' => ConnectionForm::HELP_URL, 'label' => __('Setup guide', 'rookflare')]);
                        ?>
                    </p>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Check after', 'rookflare'); ?></th>
            <td>
                <fieldset>
                    <legend class="screen-reader-text"><?php esc_html_e('Check after', 'rookflare'); ?></legend>
                    <?php foreach ($rookflare_form->allTriggers() as $rookflare_type) : ?>
                        <label class="rookflare-check">
                            <input
                                type="checkbox"
                                name="rookflare_triggers[]"
                                value="<?php echo esc_attr($rookflare_type->value); ?>"
                                <?php checked($rookflare_form->isEnabled($rookflare_type)); ?>
                            >
                            <?php
                            /* translators: %s: WordPress core, Plugins or Themes */
                            echo esc_html(sprintf(__('%s updates', 'rookflare'), $rookflare_type->label()));
                            ?>
                        </label>
                    <?php endforeach; ?>
                    <p class="description"><?php echo esc_html($rookflare_form->batchingText()); ?></p>
                </fieldset>
            </td>
        </tr>
    </table>

    <?php submit_button(); ?>
</form>
