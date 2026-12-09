<?php

declare(strict_types=1);

namespace Rookflare\Updates;

if (!defined('ABSPATH')) {
    exit;
}

enum UpdateTypeEnum: string
{
    case Core = 'core';
    case Plugin = 'plugin';
    case Theme = 'theme';

    public function label(): string
    {
        return match ($this) {
            self::Core => __('WordPress core', 'rookflare'),
            self::Plugin => __('Plugins', 'rookflare'),
            self::Theme => __('Themes', 'rookflare'),
        };
    }
}
