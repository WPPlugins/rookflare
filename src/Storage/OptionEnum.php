<?php

declare(strict_types=1);

namespace Rookflare\Storage;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Every option the plugin writes, read and written only through OptionStore.
 */
enum OptionEnum: string
{
    case Token = 'rookflare_token';
    case Triggers = 'rookflare_triggers';
    case LastResult = 'rookflare_last_result';
    case Connection = 'rookflare_connection';
    case Pending = 'rookflare_pending';
    case RefreshTriedAt = 'rookflare_refresh_tried_at';
}
