<?php

declare(strict_types=1);

namespace Rookflare\Storage;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The one place that touches the options table. Nothing is autoloaded: the options are read only by the
 * settings screen and cron, so they stay out of every other page load.
 */
final class OptionStore
{
    public function get(OptionEnum $option): mixed
    {
        return get_option($option->value, null);
    }

    public function set(OptionEnum $option, mixed $value): void
    {
        update_option($option->value, $value, false);
    }

    public function delete(OptionEnum $option): void
    {
        delete_option($option->value);
    }

    public function deleteAll(): void
    {
        foreach (OptionEnum::cases() as $option) {
            $this->delete($option);
        }
    }
}
