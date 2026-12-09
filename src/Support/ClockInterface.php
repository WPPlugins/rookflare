<?php

declare(strict_types=1);

namespace Rookflare\Support;

if (!defined('ABSPATH')) {
    exit;
}

interface ClockInterface
{
    public function now(): int;
}
