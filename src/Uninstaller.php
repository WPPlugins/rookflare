<?php

declare(strict_types=1);

namespace Rookflare;

use Rookflare\Admin\SetupNotice;
use Rookflare\Storage\OptionStore;
use Rookflare\Updates\Scheduler;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Removes everything the plugin stored, on every site of a network.
 */
final class Uninstaller
{
    public static function run(): void
    {
        if (!is_multisite()) {
            self::cleanSite();
        } else {
            foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $siteId) {
                switch_to_blog((int) $siteId);
                self::cleanSite();
                restore_current_blog();
            }
        }

        delete_metadata('user', 0, SetupNotice::DISMISSED_META, '', true);
    }

    private static function cleanSite(): void
    {
        (new OptionStore())->deleteAll();
        (new Scheduler())->clear();
    }
}
