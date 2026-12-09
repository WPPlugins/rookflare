<?php

declare(strict_types=1);

namespace Rookflare\Storage;

use Rookflare\Updates\UpdateTypeEnum;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Which kinds of update start a check. Until the settings are saved, all of them do.
 */
final class TriggerRepository
{
    public function __construct(private readonly OptionStore $options)
    {
    }

    /**
     * @return list<UpdateTypeEnum>
     */
    public function get(): array
    {
        $stored = $this->options->get(OptionEnum::Triggers);

        if (!is_array($stored)) {
            return UpdateTypeEnum::cases();
        }

        return array_values(array_filter(
            UpdateTypeEnum::cases(),
            static fn (UpdateTypeEnum $type): bool => in_array($type->value, $stored, true),
        ));
    }

    public function isEnabled(UpdateTypeEnum $type): bool
    {
        return in_array($type, $this->get(), true);
    }

    /**
     * @param list<UpdateTypeEnum> $triggers
     */
    public function save(array $triggers): void
    {
        $this->options->set(OptionEnum::Triggers, array_map(static fn (UpdateTypeEnum $type): string => $type->value, $triggers));
    }
}
