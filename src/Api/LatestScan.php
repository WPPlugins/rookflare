<?php

declare(strict_types=1);

namespace Rookflare\Api;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * A count-only summary of a check in Rookflare: the website's newest one, whatever started it, or the one a check request
 * just started or joined. Counts are pages.
 *
 * @phpstan-type StoredLatestScan array{
 *     id: string,
 *     status: string,
 *     trigger: string,
 *     queued_at: string,
 *     finished_at: ?string,
 *     pages_checked: int,
 *     pages_with_problems: int,
 *     pages_to_review: int,
 *     pages_not_checked: int,
 * }
 */
final class LatestScan
{
    private const ISO_UTC_PATTERN = '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(\.\d{1,6})?(Z|[+-]\d{2}:\d{2})$/';

    private const ID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
    private const TRIGGER_PATTERN = '/^[a-z0-9_-]{1,50}$/';

    public function __construct(
        public readonly string $id,
        public readonly ScanStatusEnum $status,
        public readonly string $trigger,
        public readonly int $queuedAt,
        public readonly ?int $finishedAt,
        public readonly int $pagesChecked,
        public readonly int $pagesWithProblems,
        public readonly int $pagesToReview,
        public readonly int $pagesNotChecked,
    ) {
    }

    /**
     * Reads Rookflare's answer or the stored copy; anything malformed means no summary at all.
     */
    public static function tryFrom(mixed $data): ?self
    {
        if (!is_array($data)) {
            return null;
        }

        $id = $data['id'] ?? null;
        $trigger = $data['trigger'] ?? null;
        $status = ScanStatusEnum::tryFrom(is_string($data['status'] ?? null) ? $data['status'] : '');
        $queuedAt = self::timestamp($data['queued_at'] ?? null);
        $finished = $data['finished_at'] ?? null;
        $finishedAt = self::timestamp($finished);
        $checked = self::count($data['pages_checked'] ?? null);
        $problems = self::count($data['pages_with_problems'] ?? null);
        $review = self::count($data['pages_to_review'] ?? null);
        $notChecked = self::count($data['pages_not_checked'] ?? null);

        if (
            !is_string($id) || preg_match(self::ID_PATTERN, $id) !== 1
            || !is_string($trigger) || preg_match(self::TRIGGER_PATTERN, $trigger) !== 1
            || $status === null || $queuedAt === null || ($finished !== null && $finishedAt === null)
            || $checked === null || $problems === null || $review === null || $notChecked === null
        ) {
            return null;
        }

        return new self(strtolower($id), $status, $trigger, $queuedAt, $finishedAt, $checked, $problems, $review, $notChecked);
    }

    /**
     * @return StoredLatestScan
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'trigger' => $this->trigger,
            'queued_at' => gmdate(DATE_ATOM, $this->queuedAt),
            'finished_at' => $this->finishedAt === null ? null : gmdate(DATE_ATOM, $this->finishedAt),
            'pages_checked' => $this->pagesChecked,
            'pages_with_problems' => $this->pagesWithProblems,
            'pages_to_review' => $this->pagesToReview,
            'pages_not_checked' => $this->pagesNotChecked,
        ];
    }

    public function hasFindings(): bool
    {
        return $this->pagesWithProblems > 0 || $this->pagesToReview > 0 || $this->pagesNotChecked > 0;
    }

    private static function count(mixed $value): ?int
    {
        return is_int($value) && $value >= 0 ? $value : null;
    }

    private static function timestamp(mixed $value): ?int
    {
        $timestamp = is_string($value) && preg_match(self::ISO_UTC_PATTERN, $value) === 1 ? strtotime($value) : false;

        return is_int($timestamp) ? $timestamp : null;
    }
}
