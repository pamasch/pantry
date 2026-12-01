<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Measurement;

use App\Domain\Measurement\IncompatibleUnitsException;
use App\Domain\Measurement\Quantity;
use App\Domain\Measurement\Unit;
use PHPUnit\Framework\TestCase;

final class QuantityTest extends TestCase
{
    public function testConvertsKilogramsToGrams(): void
    {
        $quantity = Quantity::of('1.5', Unit::KILOGRAM);

        $converted = $quantity->convertTo(Unit::GRAM);

        self::assertSame('1500.000', $converted->amount());
        self::assertSame(Unit::GRAM, $converted->unit());
    }

    public function testConvertsLitersToMilliliters(): void
    {
        $quantity = Quantity::of('0.25', Unit::LITER);

        self::assertSame('250.000', $quantity->convertTo(Unit::MILLILITER)->amount());
    }

    public function testConvertingToTheSameUnitIsANoOp(): void
    {
        $quantity = Quantity::of('3', Unit::PIECE);

        self::assertSame($quantity, $quantity->convertTo(Unit::PIECE));
    }

    public function testConvertingAcrossDimensionsThrows(): void
    {
        $quantity = Quantity::of('1', Unit::KILOGRAM);

        $this->expectException(IncompatibleUnitsException::class);

        $quantity->convertTo(Unit::LITER);
    }

    public function testAddConvertsTheOtherOperandFirst(): void
    {
        $sum = Quantity::of('500', Unit::GRAM)->add(Quantity::of('1', Unit::KILOGRAM));

        self::assertSame('1500.000', $sum->amount());
        self::assertSame(Unit::GRAM, $sum->unit());
    }

    public function testSubtractNeverGoesBelowZero(): void
    {
        $result = Quantity::of('100', Unit::GRAM)->subtract(Quantity::of('1', Unit::KILOGRAM));

        self::assertTrue($result->isZero());
    }

    public function testNegativeAmountIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Quantity::of('-1', Unit::GRAM);
    }

    public function testCoverageRatioForPartialStock(): void
    {
        $required = Quantity::of('500', Unit::GRAM);
        $available = Quantity::of('250', Unit::GRAM);

        self::assertSame(0.5, $required->coverageRatio($available));
        self::assertFalse($required->isSatisfiedBy($available));
    }

    public function testCoverageRatioAcrossUnitsOfTheSameDimension(): void
    {
        $required = Quantity::of('1', Unit::KILOGRAM);
        $available = Quantity::of('1200', Unit::GRAM);

        self::assertSame(1.2, $required->coverageRatio($available));
        self::assertTrue($required->isSatisfiedBy($available));
    }

    public function testZeroRequiredIsAlwaysSatisfied(): void
    {
        $required = Quantity::zero(Unit::GRAM);

        self::assertSame(1.0, $required->coverageRatio(Quantity::zero(Unit::GRAM)));
    }

    public function testEqualsComparesNormalizedAmountAndUnit(): void
    {
        self::assertTrue(Quantity::of('1.500', Unit::KILOGRAM)->equals(Quantity::of('1.5', Unit::KILOGRAM)));
        self::assertFalse(Quantity::of('1', Unit::KILOGRAM)->equals(Quantity::of('1', Unit::GRAM)));
    }

    public function testToStringTrimsTrailingZeros(): void
    {
        self::assertSame('1.5 kg', (string) Quantity::of('1.500', Unit::KILOGRAM));
        self::assertSame('2 pcs', (string) Quantity::of('2.000', Unit::PIECE));
    }

    /** @return iterable<string, array{string}> */
    public static function nonDecimalAmounts(): iterable
    {
        yield 'letters' => ['abc'];
        yield 'exponent' => ['1e3'];
        yield 'empty' => [''];
        yield 'comma decimal' => ['1,5'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('nonDecimalAmounts')]
    public function testRejectsAmountsThatAreNotPlainDecimals(string $amount): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Quantity::of($amount, Unit::GRAM);
    }
}
