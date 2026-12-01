<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Recipe;

use App\Domain\Recipe\Diet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DietTest extends TestCase
{
    /** @return iterable<string, array{Diet, Diet, bool}> */
    public static function satisfiesCases(): iterable
    {
        yield 'vegan recipe for a vegetarian' => [Diet::VEGAN, Diet::VEGETARIAN, true];
        yield 'vegan recipe for a vegan' => [Diet::VEGAN, Diet::VEGAN, true];
        yield 'vegetarian recipe for a vegan' => [Diet::VEGETARIAN, Diet::VEGAN, false];
        yield 'omnivore recipe for a vegetarian' => [Diet::OMNIVORE, Diet::VEGETARIAN, false];
        yield 'any recipe for an omnivore' => [Diet::OMNIVORE, Diet::OMNIVORE, true];
    }

    #[DataProvider('satisfiesCases')]
    public function testSatisfies(Diet $recipe, Diet $requirement, bool $expected): void
    {
        self::assertSame($expected, $recipe->satisfies($requirement));
    }

    public function testSatisfyingListsEveryDietThatMeetsTheRequirement(): void
    {
        self::assertSame([Diet::VEGETARIAN, Diet::VEGAN], Diet::satisfying(Diet::VEGETARIAN));
        self::assertSame([Diet::VEGAN], Diet::satisfying(Diet::VEGAN));
        self::assertSame(Diet::cases(), Diet::satisfying(Diet::OMNIVORE));
    }
}
