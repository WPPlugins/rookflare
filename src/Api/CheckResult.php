<?php

declare(strict_types=1);

namespace Rookflare\Api;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * @phpstan-import-type StoredLatestScan from LatestScan
 * @phpstan-type StoredCheckResult array{
 *     status: string,
 *     checked_at: int,
 *     reference: ?string,
 *     website_name: ?string,
 *     hostname: ?string,
 *     results_url: ?string,
 *     scans_today: ?int,
 *     scans_per_day: ?int,
 *     retry_at: ?int,
 *     latest_scan?: ?StoredLatestScan,
 * }
 */
final class CheckResult
{
    public function __construct(
        public readonly CheckStatusEnum $status,
        public readonly int $checkedAt,
        public readonly ?string $reference = null,
        public readonly ?string $websiteName = null,
        public readonly ?string $hostname = null,
        public readonly ?string $resultsUrl = null,
        public readonly ?Quota $quota = null,
        public readonly ?int $retryAt = null,
        public readonly ?LatestScan $latestScan = null,
    ) {
    }

    public function withReference(?string $reference): self
    {
        return new self(
            $this->status,
            $this->checkedAt,
            $reference,
            $this->websiteName,
            $this->hostname,
            $this->resultsUrl,
            $this->quota,
            $this->retryAt,
            $this->latestScan,
        );
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): ?self
    {
        $status = CheckStatusEnum::tryFrom(is_string($data['status'] ?? null) ? $data['status'] : '');
        $checkedAt = $data['checked_at'] ?? null;

        if ($status === null || !is_int($checkedAt)) {
            return null;
        }

        return new self(
            $status,
            $checkedAt,
            self::stringOrNull($data['reference'] ?? null),
            self::stringOrNull($data['website_name'] ?? null),
            self::stringOrNull($data['hostname'] ?? null),
            self::stringOrNull($data['results_url'] ?? null),
            Quota::tryFrom($data['scans_today'] ?? null, $data['scans_per_day'] ?? null),
            self::intOrNull($data['retry_at'] ?? null),
            LatestScan::tryFrom($data['latest_scan'] ?? null),
        );
    }

    /**
     * @return StoredCheckResult
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status->value,
            'checked_at' => $this->checkedAt,
            'reference' => $this->reference,
            'website_name' => $this->websiteName,
            'hostname' => $this->hostname,
            'results_url' => $this->resultsUrl,
            'scans_today' => $this->quota?->usedToday,
            'scans_per_day' => $this->quota?->perDay,
            'retry_at' => $this->retryAt,
            'latest_scan' => $this->latestScan?->toArray(),
        ];
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    private static function intOrNull(mixed $value): ?int
    {
        return is_int($value) ? $value : null;
    }
}
