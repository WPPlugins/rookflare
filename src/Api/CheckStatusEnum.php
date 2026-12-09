<?php

declare(strict_types=1);

namespace Rookflare\Api;

if (!defined('ABSPATH')) {
    exit;
}

enum CheckStatusEnum: string
{
    case Connected = 'connected';
    case Started = 'started';
    case Joined = 'joined';
    case InvalidToken = 'invalid_token';
    case NoPlan = 'no_plan';
    case LimitReached = 'limit_reached';
    case Paused = 'paused';
    case RateLimited = 'rate_limited';
    case Unreachable = 'unreachable';
    case Unexpected = 'unexpected';

    public function isSuccess(): bool
    {
        return in_array($this, [self::Connected, self::Started, self::Joined], true);
    }

    public function canRetryLater(): bool
    {
        return in_array($this, [self::LimitReached, self::RateLimited, self::Unreachable], true);
    }

    public function message(): string
    {
        return match ($this) {
            self::Connected => __('Connected.', 'rookflare'),
            self::Started => __('Rookflare started the check. The result appears in Rookflare in a few minutes.', 'rookflare'),
            self::Joined => __('A check for this is already running or ran in the last 24 hours, so no new one was started.', 'rookflare'),
            self::InvalidToken => __(
                'Rookflare did not accept the token. It may be rotated or revoked; copy the current one from the website settings.',
                'rookflare',
            ),
            self::NoPlan => __('Your Rookflare account has no active plan. Choose a plan in Rookflare to start checks.', 'rookflare'),
            self::LimitReached => __('Today’s checks for your plan are used up. They reset at midnight UTC.', 'rookflare'),
            self::Paused => __('Monitoring of this website is paused in Rookflare. Resume it there to start checks.', 'rookflare'),
            self::RateLimited => __('Too many requests to Rookflare. Wait a few minutes and try again.', 'rookflare'),
            self::Unreachable => __(
                'Rookflare could not be reached. Try again in a few minutes. If it keeps happening, your host may block outgoing requests.',
                'rookflare',
            ),
            self::Unexpected => __(
                'Rookflare sent an answer this plugin does not understand. Update the plugin, or contact Rookflare if it keeps happening.',
                'rookflare',
            ),
        };
    }
}
