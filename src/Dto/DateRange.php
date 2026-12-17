<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * FR-21: date filter from the URL (?from=2026-11-01&to=2026-12-01), both days included.
 */
final readonly class DateRange
{
    public function __construct(
        #[Assert\Date]
        public string $from = '',
        #[Assert\Date]
        public string $to = '',
    ) {
    }

    public function isEmpty(): bool
    {
        return '' === $this->from && '' === $this->to;
    }

    /**
     * @return array<string, string> URL parameters that keep the filter
     */
    public function toQuery(): array
    {
        return array_filter(['from' => $this->from, 'to' => $this->to], static fn (string $date): bool => '' !== $date);
    }
}
