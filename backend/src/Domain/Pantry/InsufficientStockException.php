<?php

declare(strict_types=1);

namespace App\Domain\Pantry;

use App\Domain\Measurement\Quantity;

/**
 * Thrown before anything is changed when one or more ingredients don't
 * have enough stock, so a consumption is all-or-nothing.
 */
final class InsufficientStockException extends \DomainException
{
    /**
     * @param list<array{ingredient: string, required: Quantity, available: Quantity}> $shortfalls
     */
    public function __construct(public readonly array $shortfalls)
    {
        parent::__construct('Not enough in the pantry: '.implode('; ', array_map(
            static fn (array $s): string => sprintf('%s needs %s, only %s available', $s['ingredient'], $s['required'], $s['available']),
            $shortfalls,
        )).'.');
    }
}
