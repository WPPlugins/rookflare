<?php

declare(strict_types=1);

namespace Rookflare\Admin\ViewModel;

use Rookflare\Api\CheckStatusEnum;
use Rookflare\Connection\ConnectionOutcome;
use Rookflare\Connection\ConnectionOutcomeEnum;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The message shown after a form post redirects back to the settings screen. Testing and checking say what
 * Rookflare answered, so nobody has to look for the result elsewhere.
 */
final class Notice
{
    /**
     * @param 'success'|'error'|'warning'|'info' $type
     */
    private function __construct(public readonly string $message, public readonly string $type)
    {
    }

    public static function of(ConnectionOutcome $outcome, ?string $websiteName): self
    {
        return match ($outcome->type) {
            ConnectionOutcomeEnum::Saved => new self(__('Settings saved.', 'rookflare'), 'success'),
            ConnectionOutcomeEnum::Connected, ConnectionOutcomeEnum::Tested => self::connection($outcome->answer, $websiteName),
            ConnectionOutcomeEnum::Checked => self::check($outcome->answer),
            ConnectionOutcomeEnum::Disconnected => new self(
                __('Disconnected. The token was removed from this site, so updates no longer start checks.', 'rookflare'),
                'success',
            ),
            ConnectionOutcomeEnum::InvalidToken => new self(
                __(
                    'That does not look like a deploy token. Copy the whole token, which starts with pgd_. Other settings were saved.',
                    'rookflare',
                ),
                'error',
            ),
            ConnectionOutcomeEnum::NoToken => new self(__('Add your deploy token first.', 'rookflare'), 'error'),
            ConnectionOutcomeEnum::TokenFromConfig => new self(
                __('The token is set in wp-config.php. Remove ROOKFLARE_DEPLOY_TOKEN there to disconnect.', 'rookflare'),
                'warning',
            ),
        };
    }

    public static function customEndpoint(string $url): self
    {
        /* translators: %s: address set in ROOKFLARE_ENDPOINT */
        return new self(sprintf(__('Sending to %s (set by ROOKFLARE_ENDPOINT).', 'rookflare'), $url), 'warning');
    }

    private static function connection(?CheckStatusEnum $answer, ?string $websiteName): self
    {
        $answer ??= CheckStatusEnum::Unexpected;

        if ($answer->isSuccess() && $websiteName !== null) {
            /* translators: %s: website name in Rookflare */
            $message = __('The connection works: this site is connected to %s in Rookflare.', 'rookflare');

            return new self(sprintf($message, $websiteName), 'success');
        }

        return new self($answer->message(), $answer->isSuccess() ? 'success' : 'error');
    }

    private static function check(?CheckStatusEnum $answer): self
    {
        $answer ??= CheckStatusEnum::Unexpected;

        return new self($answer->message(), $answer->isSuccess() ? 'success' : 'warning');
    }
}
