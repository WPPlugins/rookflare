<?php

declare(strict_types=1);

namespace Rookflare\Storage;

use Rookflare\Updates\PendingUpdates;

if (!defined('ABSPATH')) {
    exit;
}

final class PendingUpdatesRepository
{
    public function __construct(private readonly OptionStore $options)
    {
    }

    public function get(): PendingUpdates
    {
        $stored = $this->options->get(OptionEnum::Pending);

        return PendingUpdates::fromArray(is_array($stored) ? $stored : []);
    }

    public function save(PendingUpdates $pending): void
    {
        if ($pending->isEmpty()) {
            $this->clear();

            return;
        }

        $this->options->set(OptionEnum::Pending, $pending->toArray());
    }

    public function clear(): void
    {
        $this->options->delete(OptionEnum::Pending);
    }
}
