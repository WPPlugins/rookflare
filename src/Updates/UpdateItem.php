<?php

declare(strict_types=1);

namespace Rookflare\Updates;

if (!defined('ABSPATH')) {
    exit;
}

final class UpdateItem
{
    public function __construct(public readonly UpdateTypeEnum $type, public readonly string $slug)
    {
    }

    public static function fromArray(mixed $data): ?self
    {
        if (!is_array($data) || !is_string($data['type'] ?? null) || !is_string($data['slug'] ?? null) || $data['slug'] === '') {
            return null;
        }

        $type = UpdateTypeEnum::tryFrom($data['type']);

        return $type === null ? null : new self($type, $data['slug']);
    }

    public function key(): string
    {
        return $this->type->value . ':' . $this->slug;
    }

    /**
     * @return array{type: string, slug: string}
     */
    public function toArray(): array
    {
        return ['type' => $this->type->value, 'slug' => $this->slug];
    }
}
