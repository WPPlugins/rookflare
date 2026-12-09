<?php

declare(strict_types=1);

namespace Rookflare\Connection;

use Rookflare\Api\CheckResult;
use Rookflare\Api\Client;
use Rookflare\Api\DeployToken;
use Rookflare\Storage\CheckResultRepository;
use Rookflare\Storage\PendingUpdatesRepository;
use Rookflare\Storage\TokenRepository;
use Rookflare\Storage\TriggerRepository;
use Rookflare\Support\ClockInterface;
use Rookflare\Updates\ReferenceBuilder;
use Rookflare\Updates\Scheduler;
use Rookflare\Updates\UpdateTypeEnum;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * What can be done with the connection to Rookflare. Each use case returns its outcome and Rookflare's answer;
 * it knows no screen.
 */
final class ConnectionService
{
    private const REFRESH_AFTER_SECONDS = 5 * MINUTE_IN_SECONDS;
    private const REFRESH_WHILE_RUNNING_AFTER_SECONDS = MINUTE_IN_SECONDS;
    private const REFRESH_TIMEOUT_SECONDS = 5;

    public function __construct(
        private readonly TokenRepository $tokens,
        private readonly TriggerRepository $triggers,
        private readonly CheckResultRepository $results,
        private readonly PendingUpdatesRepository $pending,
        private readonly Client $client,
        private readonly Scheduler $scheduler,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * An empty token field keeps the saved token, so the form can change triggers alone. A new token forgets what
     * the previous one's website answered, so the screen never shows another website's results.
     *
     * @param list<string> $triggerValues
     */
    public function save(array $triggerValues, string $rawToken): ConnectionOutcome
    {
        $this->triggers->save(array_values(array_filter(
            UpdateTypeEnum::cases(),
            static fn (UpdateTypeEnum $type): bool => in_array($type->value, $triggerValues, true),
        )));

        $rawToken = trim($rawToken);

        if ($rawToken === '' || $this->tokens->isFromConfig()) {
            return new ConnectionOutcome(ConnectionOutcomeEnum::Saved);
        }

        $token = DeployToken::tryFrom($rawToken);

        if ($token === null) {
            return new ConnectionOutcome(ConnectionOutcomeEnum::InvalidToken);
        }

        if ($this->tokens->get()?->value !== $token->value) {
            $this->results->delete();
        }

        $this->tokens->save($token);
        $answer = $this->client->verify($token);
        $this->results->recordConnection($answer);

        return new ConnectionOutcome(ConnectionOutcomeEnum::Connected, $answer->status);
    }

    public function test(): ConnectionOutcome
    {
        $token = $this->tokens->get();

        if ($token === null) {
            return new ConnectionOutcome(ConnectionOutcomeEnum::NoToken);
        }

        $answer = $this->client->verify($token);
        $this->results->recordConnection($answer);

        return new ConnectionOutcome(ConnectionOutcomeEnum::Tested, $answer->status);
    }

    /**
     * Reads the website's latest check again when the stored answer is old, sooner while that check runs. A GET:
     * it starts nothing and uses no check; an answer that does not come keeps what is stored, and the attempt is
     * remembered so an unreachable Rookflare does not slow down every visit to the screen.
     */
    public function refresh(): void
    {
        $token = $this->tokens->get();
        $now = $this->clock->now();

        if ($token === null || !$this->isRefreshDue($this->results->connection(), $this->results->refreshTriedAt(), $now)) {
            return;
        }

        $this->results->markRefreshTried($now);
        $this->results->recordConnection($this->client->verify($token, self::REFRESH_TIMEOUT_SECONDS));
    }

    public function checkNow(): ConnectionOutcome
    {
        $token = $this->tokens->get();

        if ($token === null) {
            return new ConnectionOutcome(ConnectionOutcomeEnum::NoToken);
        }

        $result = $this->client->trigger($token, ReferenceBuilder::manual($this->clock->now()));

        $this->results->recordCheck($result);

        return new ConnectionOutcome(ConnectionOutcomeEnum::Checked, $result->status);
    }

    /**
     * Forgets the token, the answers and anything waiting to be sent; the trigger choice stays. A token set in
     * wp-config.php can only be removed there.
     */
    public function disconnect(): ConnectionOutcome
    {
        if ($this->tokens->isFromConfig()) {
            return new ConnectionOutcome(ConnectionOutcomeEnum::TokenFromConfig);
        }

        $this->tokens->delete();
        $this->results->delete();
        $this->pending->clear();
        $this->scheduler->clear();

        return new ConnectionOutcome(ConnectionOutcomeEnum::Disconnected);
    }

    private function isRefreshDue(?CheckResult $connection, ?int $triedAt, int $now): bool
    {
        $maxAge = $connection?->latestScan?->status->isActive() === true
            ? self::REFRESH_WHILE_RUNNING_AFTER_SECONDS
            : self::REFRESH_AFTER_SECONDS;
        $since = max($connection->checkedAt ?? 0, $triedAt ?? 0);

        return $since === 0 || $since > $now || $now - $since > $maxAge;
    }
}
