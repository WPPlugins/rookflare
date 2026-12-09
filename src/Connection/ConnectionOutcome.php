<?php

declare(strict_types=1);

namespace Rookflare\Connection;

use Rookflare\Api\CheckStatusEnum;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * What a use case did and, when it asked Rookflare, what Rookflare answered.
 */
final class ConnectionOutcome
{
    public function __construct(
        public readonly ConnectionOutcomeEnum $type,
        public readonly ?CheckStatusEnum $answer = null,
    ) {
    }
}
