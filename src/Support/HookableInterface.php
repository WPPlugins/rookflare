<?php

declare(strict_types=1);

namespace Rookflare\Support;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * A service that attaches its own WordPress hooks; the plugin boots by registering each one.
 */
interface HookableInterface
{
    public function register(): void;
}
