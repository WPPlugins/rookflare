<?php

declare(strict_types=1);

namespace Rookflare\Admin\ViewModel;

if (!defined('ABSPATH')) {
    exit;
}

final class Fact
{
    public function __construct(
        public readonly string $label,
        public readonly string $value,
        public readonly ?ToneEnum $tone = null,
    ) {
    }
}
