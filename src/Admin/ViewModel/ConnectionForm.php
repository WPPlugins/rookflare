<?php

declare(strict_types=1);

namespace Rookflare\Admin\ViewModel;

use Rookflare\Api\DeployToken;
use Rookflare\Updates\Scheduler;
use Rookflare\Updates\UpdateTypeEnum;

if (!defined('ABSPATH')) {
    exit;
}

final class ConnectionForm
{
    public const HELP_URL = 'https://rookflare.com/integrations/wordpress/';

    /**
     * @param list<UpdateTypeEnum> $triggers
     */
    public function __construct(
        public readonly ?DeployToken $token,
        public readonly bool $isTokenFromConfig,
        public readonly array $triggers,
    ) {
    }

    public function hasToken(): bool
    {
        return $this->token !== null;
    }

    public function tokenHint(): string
    {
        return $this->token?->hint() ?? '';
    }

    public function isEnabled(UpdateTypeEnum $type): bool
    {
        return in_array($type, $this->triggers, true);
    }

    public function batchingText(): string
    {
        return sprintf(
            /* translators: 1: minutes after the last update, 2: most minutes after the first update */
            __(
                'Updates close together start one check, %1$d minutes after the last one (at most %2$d minutes after the first).',
                'rookflare',
            ),
            intdiv(Scheduler::QUIET_SECONDS, MINUTE_IN_SECONDS),
            intdiv(Scheduler::MAX_WAIT_SECONDS, MINUTE_IN_SECONDS),
        );
    }

    /**
     * @return list<UpdateTypeEnum>
     */
    public function allTriggers(): array
    {
        return UpdateTypeEnum::cases();
    }
}
