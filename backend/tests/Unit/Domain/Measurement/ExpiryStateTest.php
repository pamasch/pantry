<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Measurement;

use App\Domain\Measurement\ExpiryState;
use PHPUnit\Framework\TestCase;

final class ExpiryStateTest extends TestCase
{
    public function testNoDateIsUnknown(): void
    {
        self::assertSame(ExpiryState::UNKNOWN, ExpiryState::forDate(null, new \DateTimeImmutable('2026-12-01')));
    }

    public function testPastDateIsExpired(): void
    {
        $state = ExpiryState::forDate(new \DateTimeImmutable('2026-11-30'), new \DateTimeImmutable('2026-12-01'));

        self::assertSame(ExpiryState::EXPIRED, $state);
    }

    public function testWithinThresholdIsExpiringSoon(): void
    {
        $state = ExpiryState::forDate(
            new \DateTimeImmutable('2026-12-03'),
            new \DateTimeImmutable('2026-12-01'),
            soonThresholdDays: 3,
        );

        self::assertSame(ExpiryState::EXPIRING_SOON, $state);
    }

    public function testBeyondThresholdIsFresh(): void
    {
        $state = ExpiryState::forDate(
            new \DateTimeImmutable('2026-12-10'),
            new \DateTimeImmutable('2026-12-01'),
            soonThresholdDays: 3,
        );

        self::assertSame(ExpiryState::FRESH, $state);
    }

    public function testTodayIsExpiringSoon(): void
    {
        $state = ExpiryState::forDate(new \DateTimeImmutable('2026-12-01'), new \DateTimeImmutable('2026-12-01'));

        self::assertSame(ExpiryState::EXPIRING_SOON, $state);
    }
}
