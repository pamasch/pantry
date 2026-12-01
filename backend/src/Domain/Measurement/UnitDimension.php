<?php

declare(strict_types=1);

namespace App\Domain\Measurement;

enum UnitDimension: string
{
    case MASS = 'mass';
    case VOLUME = 'volume';
    case COUNT = 'count';
}
