<?php

declare(strict_types=1);

namespace Rookflare\Support;

if (!defined('ABSPATH')) {
    exit;
}

final class SystemClock implements ClockInterface
{
    public function now(): int
    {
        return time();
    }
}
