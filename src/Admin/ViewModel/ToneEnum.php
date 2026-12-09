<?php

declare(strict_types=1);

namespace Rookflare\Admin\ViewModel;

if (!defined('ABSPATH')) {
    exit;
}

enum ToneEnum: string
{
    case Ok = 'ok';
    case Warning = 'warning';
    case Critical = 'critical';
    case Muted = 'muted';
}
