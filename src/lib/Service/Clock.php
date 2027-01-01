<?php

declare(strict_types=1);

namespace USDebt\Service;

use DateTimeImmutable;
use DateTimeZone;

/**
 * "Now" and "today" in America/New_York, read fresh each time it is asked.
 * With no argument it is the real clock. Tests pass a fixed moment, so their
 * results do not change as the calendar moves.
 */
final class Clock
{
    public function __construct(private readonly ?DateTimeImmutable $fixed = null)
    {
    }

    public function now(): DateTimeImmutable
    {
        $zone = new DateTimeZone('America/New_York');
        return $this->fixed?->setTimezone($zone) ?? new DateTimeImmutable('now', $zone);
    }

    /** Midnight at the start of today. */
    public function today(): DateTimeImmutable
    {
        return $this->now()->setTime(0, 0);
    }
}
