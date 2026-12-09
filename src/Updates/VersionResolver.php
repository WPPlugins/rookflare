<?php

declare(strict_types=1);

namespace Rookflare\Updates;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Looks up the installed version of what was updated, for the deploy reference.
 */
final class VersionResolver
{
    public function versionOf(UpdateTypeEnum $type, string $slug): ?string
    {
        $version = match ($type) {
            UpdateTypeEnum::Core => get_bloginfo('version'),
            UpdateTypeEnum::Plugin => self::pluginVersion($slug),
            UpdateTypeEnum::Theme => self::themeVersion($slug),
        };

        return is_string($version) && $version !== '' ? $version : null;
    }

    private static function pluginVersion(string $pluginFile): mixed
    {
        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        return get_plugins()[$pluginFile]['Version'] ?? null;
    }

    private static function themeVersion(string $stylesheet): mixed
    {
        $theme = wp_get_theme($stylesheet);

        return $theme->exists() ? $theme->get('Version') : null;
    }
}
