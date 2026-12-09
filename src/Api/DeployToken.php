<?php

declare(strict_types=1);

namespace Rookflare\Api;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * A Rookflare deploy hook token. Only well-formed tokens exist as objects, so nothing else is ever sent.
 */
final class DeployToken
{
    private const PATTERN = '/^pgd_[A-Za-z0-9_-]{20,128}$/';

    private function __construct(public readonly string $value)
    {
    }

    public static function tryFrom(mixed $value): ?self
    {
        return is_string($value) && preg_match(self::PATTERN, $value) === 1 ? new self($value) : null;
    }

    public function hint(): string
    {
        return '…' . substr($this->value, -4);
    }
}
