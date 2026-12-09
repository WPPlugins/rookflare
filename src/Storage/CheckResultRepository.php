<?php

declare(strict_types=1);

namespace Rookflare\Storage;

use Rookflare\Api\CheckResult;
use Rookflare\Api\CheckStatusEnum;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The answer to the latest check, and what the latest answer said about the connection itself.
 */
final class CheckResultRepository
{
    public function __construct(private readonly OptionStore $options)
    {
    }

    public function lastResult(): ?CheckResult
    {
        return $this->read(OptionEnum::LastResult);
    }

    public function connection(): ?CheckResult
    {
        return $this->read(OptionEnum::Connection);
    }

    /**
     * The answer to a check is the last check, and also tells what Rookflare knows about the connection.
     */
    public function recordCheck(CheckResult $result): void
    {
        $this->options->set(OptionEnum::LastResult, $result->toArray());
        $this->recordConnection($result);
    }

    /**
     * Only answers that say something about the token or the account replace the connection;
     * a network error or a full quota leaves the last known website and quota in place.
     */
    public function recordConnection(CheckResult $result): void
    {
        $isAboutAccount = $result->status->isSuccess()
            || in_array($result->status, [CheckStatusEnum::InvalidToken, CheckStatusEnum::NoPlan], true);

        if ($isAboutAccount) {
            $this->options->set(OptionEnum::Connection, $result->withReference(null)->toArray());
        }
    }

    public function refreshTriedAt(): ?int
    {
        $triedAt = $this->options->get(OptionEnum::RefreshTriedAt);

        return is_int($triedAt) ? $triedAt : null;
    }

    public function markRefreshTried(int $now): void
    {
        $this->options->set(OptionEnum::RefreshTriedAt, $now);
    }

    public function delete(): void
    {
        $this->options->delete(OptionEnum::LastResult);
        $this->options->delete(OptionEnum::Connection);
        $this->options->delete(OptionEnum::RefreshTriedAt);
    }

    private function read(OptionEnum $option): ?CheckResult
    {
        $stored = $this->options->get($option);

        return is_array($stored) ? CheckResult::fromArray($stored) : null;
    }
}
