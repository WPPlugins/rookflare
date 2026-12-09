<?php

declare(strict_types=1);

namespace Rookflare\Updates;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Updates seen since the last check was sent, plus whether the next send is the one allowed retry.
 */
final class PendingUpdates
{
    private const MAX_ITEMS = 50;

    /**
     * @param array<string, UpdateItem> $items keyed by UpdateItem::key()
     */
    private function __construct(
        public readonly array $items,
        public readonly ?int $firstSeenAt,
        public readonly bool $isRetry,
    ) {
    }

    public static function empty(): self
    {
        return new self([], null, false);
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $pending = self::empty();
        $storedItems = is_array($data['items'] ?? null) ? $data['items'] : [];

        foreach ($storedItems as $stored) {
            $item = UpdateItem::fromArray($stored);

            if ($item !== null) {
                $pending = $pending->with($item->type, $item->slug, 0);
            }
        }

        $firstSeenAt = $data['first_seen_at'] ?? null;

        return new self(
            $pending->items,
            is_int($firstSeenAt) && !$pending->isEmpty() ? $firstSeenAt : null,
            ($data['is_retry'] ?? false) === true,
        );
    }

    /**
     * Adding an update starts a fresh round: it is no longer a retry of an earlier refused send.
     */
    public function with(UpdateTypeEnum $type, string $slug, int $now): self
    {
        $item = new UpdateItem($type, $slug);
        $items = $this->items;
        unset($items[$item->key()]);
        $items[$item->key()] = $item;

        return new self(array_slice($items, -self::MAX_ITEMS, null, true), $this->firstSeenAt ?? $now, false);
    }

    /**
     * What is left after a send: updates that arrived while it was on its way.
     */
    public function without(self $sent, int $now): self
    {
        $items = array_diff_key($this->items, $sent->items);

        return $items === [] ? self::empty() : new self($items, $now, false);
    }

    public function asRetry(): self
    {
        return new self($this->items, $this->firstSeenAt, true);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function count(): int
    {
        return count($this->items);
    }

    /**
     * @return array{items: list<array{type: string, slug: string}>, first_seen_at: ?int, is_retry: bool}
     */
    public function toArray(): array
    {
        return [
            'items' => array_values(array_map(static fn (UpdateItem $item): array => $item->toArray(), $this->items)),
            'first_seen_at' => $this->firstSeenAt,
            'is_retry' => $this->isRetry,
        ];
    }
}
