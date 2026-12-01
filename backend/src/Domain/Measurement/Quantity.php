<?php

declare(strict_types=1);

namespace App\Domain\Measurement;

use Doctrine\ORM\Mapping as ORM;

/**
 * An amount with a unit, e.g. "250 g" or "2 pcs".
 *
 * This is a Doctrine Embeddable, not a standalone entity: it has no identity
 * of its own and is always owned by exactly one PantryItem, RecipeIngredient
 * or ShoppingListItem row (via #[ORM\Embedded]).
 *
 * Amounts are stored and compared as decimal strings via bcmath rather than
 * float, so repeated unit conversions and additions don't accumulate
 * floating-point error.
 */
#[ORM\Embeddable]
final class Quantity
{
    private const int SCALE = 3;

    /** @var numeric-string */
    #[ORM\Column(type: 'string', length: 32)]
    private string $amount;

    #[ORM\Column(type: 'string', length: 20, enumType: Unit::class)]
    private Unit $unit;

    public function __construct(string|int|float $amount, Unit $unit)
    {
        $amount = (string) $amount;
        // bcmath throws a bare ValueError on anything else (e.g. "abc", "1e3").
        if (!is_numeric($amount) || 1 !== preg_match('/^-?\d+(\.\d+)?$/', $amount)) {
            throw new \InvalidArgumentException(sprintf('Quantity amount must be a decimal number, got "%s".', $amount));
        }
        $normalized = bcadd($amount, '0', self::SCALE);
        if (bccomp($normalized, '0', self::SCALE) < 0) {
            throw new \InvalidArgumentException(sprintf('Quantity amount cannot be negative, got "%s".', $amount));
        }

        $this->amount = $normalized;
        $this->unit = $unit;
    }

    public static function of(string|int|float $amount, Unit $unit): self
    {
        return new self($amount, $unit);
    }

    public static function zero(Unit $unit): self
    {
        return new self('0', $unit);
    }

    public function amount(): string
    {
        return $this->amount;
    }

    public function unit(): Unit
    {
        return $this->unit;
    }

    public function isZero(): bool
    {
        return 0 === bccomp($this->amount, '0', self::SCALE);
    }

    /** Convert this quantity into $target, which must be the same dimension. */
    public function convertTo(Unit $target): self
    {
        if ($target === $this->unit) {
            return $this;
        }
        $this->assertSameDimension($target);

        $baseAmount = bcmul($this->amount, $this->unit->toBaseFactor(), self::SCALE);
        $converted = bcdiv($baseAmount, $target->toBaseFactor(), self::SCALE);

        return new self($converted, $target);
    }

    /** Add $other, converting it into this quantity's unit first. */
    public function add(self $other): self
    {
        $this->assertSameDimension($other->unit);
        $otherInThisUnit = $other->convertTo($this->unit);

        return new self(bcadd($this->amount, $otherInThisUnit->amount, self::SCALE), $this->unit);
    }

    /** Subtract $other, converting it into this quantity's unit first. Never goes below zero. */
    public function subtract(self $other): self
    {
        $this->assertSameDimension($other->unit);
        $otherInThisUnit = $other->convertTo($this->unit);
        $result = bcsub($this->amount, $otherInThisUnit->amount, self::SCALE);

        if (bccomp($result, '0', self::SCALE) < 0) {
            $result = '0';
        }

        return new self($result, $this->unit);
    }

    /**
     * How much of this (required) quantity is covered by $available, as a
     * ratio from 0.0 (none available) to 1.0+ (fully covered or more).
     * A required quantity of zero is always considered fully covered.
     */
    public function coverageRatio(self $available): float
    {
        $this->assertSameDimension($available->unit);
        if ($this->isZero()) {
            return 1.0;
        }

        $availableInThisUnit = $available->convertTo($this->unit);
        $ratio = (float) bcdiv($availableInThisUnit->amount, $this->amount, 6);

        return max(0.0, $ratio);
    }

    public function isSatisfiedBy(self $available): bool
    {
        return $this->coverageRatio($available) >= 1.0;
    }

    public function equals(self $other): bool
    {
        return $this->unit === $other->unit && 0 === bccomp($this->amount, $other->amount, self::SCALE);
    }

    private function assertSameDimension(Unit $other): void
    {
        if ($this->unit->dimension() !== $other->dimension()) {
            throw new IncompatibleUnitsException($this->unit, $other);
        }
    }

    public function __toString(): string
    {
        $trimmed = rtrim(rtrim($this->amount, '0'), '.');

        return sprintf('%s %s', '' === $trimmed ? '0' : $trimmed, $this->unit->label());
    }
}
