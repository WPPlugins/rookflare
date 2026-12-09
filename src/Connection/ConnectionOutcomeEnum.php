<?php

declare(strict_types=1);

namespace Rookflare\Connection;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * What a ConnectionService use case did. The admin turns it into a notice; the value travels in the redirect.
 */
enum ConnectionOutcomeEnum: string
{
    case Saved = 'saved';
    case Connected = 'connected';
    case Tested = 'tested';
    case Checked = 'checked';
    case Disconnected = 'disconnected';
    case InvalidToken = 'invalid_token';
    case NoToken = 'no_token';
    case TokenFromConfig = 'token_from_config';
}
