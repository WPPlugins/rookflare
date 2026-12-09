<?php

declare(strict_types=1);

namespace Rookflare\Api;

if (!defined('ABSPATH')) {
    exit;
}

enum ScanStatusEnum: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function isActive(): bool
    {
        return in_array($this, [self::Queued, self::Running], true);
    }
}
