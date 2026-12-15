<?php

declare(strict_types=1);

namespace Siberfx\AiSearch\DTO;

use DateTimeImmutable;

/**
 * Result of one diagnostic check. Evidence must never contain secrets.
 */
final readonly class DiagnosticResult
{
    public const PASS = 'pass';

    public const WARNING = 'warning';

    public const FAIL = 'fail';

    public const SKIPPED = 'skipped';

    /**
     * @param  array<string, mixed>  $evidence
     */
    public function __construct(
        public string $id,
        public string $status,
        public string $severity,
        public string $message,
        public array $evidence = [],
        public ?string $remediation = null,
        public DateTimeImmutable $checkedAt = new DateTimeImmutable,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'severity' => $this->severity,
            'message' => $this->message,
            'evidence' => $this->evidence,
            'remediation' => $this->remediation,
            'checked_at' => $this->checkedAt->format(DATE_ATOM),
        ];
    }
}
