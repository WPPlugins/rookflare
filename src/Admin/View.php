<?php

declare(strict_types=1);

namespace Rookflare\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Renders a template from views/ with its props. Templates are fixed names, never user input.
 */
final class View
{
    /**
     * @param array<string, mixed> $props
     */
    public static function render(string $template, array $props = []): void
    {
        $path = dirname(ROOKFLARE_FILE) . '/views/' . $template . '.php';

        (static function (string $rookflarePath, array $props): void {
            require $rookflarePath;
        })($path, $props);
    }

    public static function dateTime(int $timestamp): string
    {
        $date = get_option('date_format');
        $time = get_option('time_format');
        $formatted = wp_date(is_string($date) && is_string($time) ? $date . ' ' . $time : 'Y-m-d H:i', $timestamp);

        return is_string($formatted) ? $formatted : '';
    }
}
