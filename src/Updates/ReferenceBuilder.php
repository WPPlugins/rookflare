<?php

declare(strict_types=1);

namespace Rookflare\Updates;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Builds the deploy reference Rookflare shows in the scan history, e.g. "wp:woocommerce@9.4.1+core@6.7.1".
 * Rookflare accepts [A-Za-z0-9_.-/:@+#] and at most 120 characters, and treats the same reference
 * within a day as the same deploy.
 */
final class ReferenceBuilder
{
    public const MAX_LENGTH = 120;

    private const PREFIX = 'wp:';
    private const MANUAL = 'manual';
    private const PART_MAX_LENGTH = 50;

    /**
     * @param callable(UpdateTypeEnum, string): ?string $versionOf
     */
    public static function build(PendingUpdates $pending, callable $versionOf): string
    {
        $parts = [];

        foreach ($pending->items as $item) {
            $name = self::clean($item->type === UpdateTypeEnum::Core ? 'core' : self::nameOf($item->type, $item->slug));
            $version = self::clean((string) ($versionOf($item->type, $item->slug) ?? ''));

            if ($name !== '') {
                $parts[] = $version === '' ? $name : $name . '@' . $version;
            }
        }

        return self::join($parts);
    }

    public static function manual(int $now): string
    {
        return self::PREFIX . self::MANUAL . '-' . gmdate('YmdHis', $now);
    }

    public static function isManual(string $reference): bool
    {
        return str_starts_with($reference, self::PREFIX . self::MANUAL . '-');
    }

    /**
     * Turns a reference back into words for the settings page: "woocommerce 9.4.1, core 6.7.1".
     */
    public static function describe(string $reference): ?string
    {
        if (!str_starts_with($reference, self::PREFIX)) {
            return null;
        }

        $body = substr($reference, strlen(self::PREFIX));

        if ($body === 'update' || str_starts_with($body, self::MANUAL . '-')) {
            return null;
        }

        $parts = array_map(
            static function (string $part): string {
                if (preg_match('/^(\d+)more$/', $part, $match) === 1) {
                    /* translators: %d: number of further updates */
                    return sprintf(__('%d more', 'rookflare'), (int) $match[1]);
                }

                return str_replace('@', ' ', $part);
            },
            explode('+', $body),
        );

        return implode(', ', $parts);
    }

    /**
     * Parts are at most 101 characters ("name@version", 50 each), so the first one and any count of the rest
     * always fit; later parts that don't become "+Nmore".
     *
     * @param list<string> $parts
     */
    private static function join(array $parts): string
    {
        if ($parts === []) {
            return self::PREFIX . 'update';
        }

        $reference = self::PREFIX;

        foreach ($parts as $index => $part) {
            $more = '+' . (count($parts) - $index) . 'more';
            $candidate = $reference . ($index === 0 ? '' : '+') . $part;
            $isLast = $index === count($parts) - 1;

            if (strlen($candidate) > self::MAX_LENGTH || (!$isLast && strlen($candidate) + strlen($more) > self::MAX_LENGTH)) {
                return $reference . $more;
            }

            $reference = $candidate;
        }

        return $reference;
    }

    private static function nameOf(UpdateTypeEnum $type, string $slug): string
    {
        if ($type === UpdateTypeEnum::Plugin) {
            $directory = dirname($slug);

            return $directory === '.' ? basename($slug, '.php') : $directory;
        }

        return $slug;
    }

    private static function clean(string $value): string
    {
        return substr((string) preg_replace('/[^A-Za-z0-9_.\-]/', '', $value), 0, self::PART_MAX_LENGTH);
    }
}
