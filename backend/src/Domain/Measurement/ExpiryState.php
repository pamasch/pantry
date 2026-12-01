<?php

declare(strict_types=1);

namespace App\Domain\Measurement;

/**
 * Traffic-light state of a perishable item relative to its best-before date.
 * The frontend renders this 1:1 as a `data-state` attribute.
 */
enum ExpiryState: string
{
    case UNKNOWN = 'unknown';
    case FRESH = 'fresh';
    case EXPIRING_SOON = 'expiring_soon';
    case EXPIRED = 'expired';

    public static function forDate(?\DateTimeImmutable $bestBeforeDate, \DateTimeImmutable $asOf, int $soonThresholdDays = 3): self
    {
        if (null === $bestBeforeDate) {
            return self::UNKNOWN;
        }

        $daysLeft = (int) $asOf->setTime(0, 0)->diff($bestBeforeDate->setTime(0, 0))->format('%r%a');

        if ($daysLeft < 0) {
            return self::EXPIRED;
        }

        if ($daysLeft <= $soonThresholdDays) {
            return self::EXPIRING_SOON;
        }

        return self::FRESH;
    }
}
