<?php

declare(strict_types=1);

namespace App\Domain\Measurement;

/**
 * Units a Quantity can be expressed in. Each unit belongs to exactly one
 * UnitDimension; conversion is only ever defined between units of the same
 * dimension (you cannot convert liters to grams).
 */
enum Unit: string
{
    case GRAM = 'g';
    case KILOGRAM = 'kg';
    case MILLILITER = 'ml';
    case LITER = 'l';
    case PIECE = 'pcs';

    public function dimension(): UnitDimension
    {
        return match ($this) {
            self::GRAM, self::KILOGRAM => UnitDimension::MASS,
            self::MILLILITER, self::LITER => UnitDimension::VOLUME,
            self::PIECE => UnitDimension::COUNT,
        };
    }

    /**
     * Factor to convert one unit of $this into the dimension's base unit
     * (gram for mass, milliliter for volume, piece for count).
     */
    /** @return numeric-string */
    public function toBaseFactor(): string
    {
        return match ($this) {
            self::GRAM, self::MILLILITER, self::PIECE => '1',
            self::KILOGRAM, self::LITER => '1000',
        };
    }

    public function label(): string
    {
        return $this->value;
    }
}
