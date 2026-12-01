<?php

declare(strict_types=1);

namespace App\Domain\Measurement;

final class IncompatibleUnitsException extends \DomainException
{
    public function __construct(Unit $left, Unit $right)
    {
        parent::__construct(sprintf(
            'Cannot combine quantities in incompatible units "%s" (%s) and "%s" (%s).',
            $left->value,
            $left->dimension()->value,
            $right->value,
            $right->dimension()->value,
        ));
    }
}
