<?php

declare(strict_types=1);

namespace Rookflare\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * admin-post actions; each value is also its nonce action.
 */
enum ActionEnum: string
{
    case Save = 'rookflare_save';
    case Test = 'rookflare_test';
    case CheckNow = 'rookflare_check_now';
    case Disconnect = 'rookflare_disconnect';
    case DismissSetup = 'rookflare_dismiss_setup';

    public function hook(): string
    {
        return 'admin_post_' . $this->value;
    }
}
