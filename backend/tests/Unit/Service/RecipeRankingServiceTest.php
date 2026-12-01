<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Domain\Measurement\Quantity;
use App\Domain\Measurement\Unit;
use App\Domain\Recipe\RecipeIngredientCoverage;
use App\Entity\Ingredient;
use App\Entity\Recipe;
use App\Repository\RecipeRepository;
use App\Service\PantryCoverageCalculatorInterface;
use App\Service\RecipeRankingService;
use PHPUnit\Framework\TestCase;

/**
 * True unit tests: RecipeRepository and PantryCoverageCalculator are
 * mocked, so this never touches a database. It only exercises
 * RecipeRankingService's own scoring and ordering logic.
 */
final class RecipeRankingServiceTest extends TestCase
{
    public function testFullyCoveredRecipeExpiringSoonOutranksPartiallyCoveredOne(): void
    {
        $flour = new Ingredient('Flour');
        $pancakes = new Recipe('Pancakes');
        $pancakes->addIngredient($flour, Quantity::of('300', Unit::GRAM));

        $bread = new Recipe('Bread');
        $bread->addIngredient($flour, Quantity::of('2', Unit::KILOGRAM));

        $this->setId($pancakes, 1);
        $this->setId($bread, 2);

        $recipeRepository = $this->createStub(RecipeRepository::class);
        $recipeRepository->method('findRankingCandidates')->willReturn([
            ['recipeId' => 1, 'totalIngredients' => 1, 'matchedIngredients' => 1, 'soonestExpiry' => '2026-12-03'],
            ['recipeId' => 2, 'totalIngredients' => 1, 'matchedIngredients' => 1, 'soonestExpiry' => '2026-12-03'],
        ]);
        $recipeRepository->method('find')->willReturnMap([
            [1, $pancakes],
            [2, $bread],
        ]);

        $coverageCalculator = $this->createStub(PantryCoverageCalculatorInterface::class);
        $coverageCalculator->method('coveragesFor')->willReturnCallback(
            static fn (Recipe $recipe): array => $recipe === $pancakes
                ? [new RecipeIngredientCoverage($flour, Quantity::of('300', Unit::GRAM), Quantity::of('1000', Unit::GRAM), 3.333)]
                : [new RecipeIngredientCoverage($flour, Quantity::of('2', Unit::KILOGRAM), Quantity::of('1', Unit::KILOGRAM), 0.5)],
        );

        $service = new RecipeRankingService($recipeRepository, $coverageCalculator);
        $rankings = $service->rank(asOf: new \DateTimeImmutable('2026-12-01'));

        self::assertCount(2, $rankings);
        self::assertSame('Pancakes', $rankings[0]->recipe->getTitle());
        self::assertSame('Bread', $rankings[1]->recipe->getTitle());
        self::assertTrue($rankings[0]->isFullyAvailable());
        self::assertFalse($rankings[1]->isFullyAvailable());
        // Both expire in 2 days -> urgency = (7-2)/7 = 5/7; weight = 1 + 5/7 * 0.5.
        self::assertEqualsWithDelta(1.0 * (1 + (5 / 7) * 0.5), $rankings[0]->score, 0.0001);
        self::assertEqualsWithDelta(0.5 * (1 + (5 / 7) * 0.5), $rankings[1]->score, 0.0001);
    }

    public function testRecipeWithNoKnownExpiryGetsNoUrgencyBonus(): void
    {
        $milk = new Ingredient('Milk');
        $cereal = new Recipe('Cereal');
        $cereal->addIngredient($milk, Quantity::of('200', Unit::MILLILITER));
        $this->setId($cereal, 1);

        $recipeRepository = $this->createStub(RecipeRepository::class);
        $recipeRepository->method('findRankingCandidates')->willReturn([
            ['recipeId' => 1, 'totalIngredients' => 1, 'matchedIngredients' => 1, 'soonestExpiry' => null],
        ]);
        $recipeRepository->method('find')->willReturn($cereal);

        $coverageCalculator = $this->createStub(PantryCoverageCalculatorInterface::class);
        $coverageCalculator->method('coveragesFor')->willReturn([
            new RecipeIngredientCoverage($milk, Quantity::of('200', Unit::MILLILITER), Quantity::of('200', Unit::MILLILITER), 1.0),
        ]);

        $service = new RecipeRankingService($recipeRepository, $coverageCalculator);
        $rankings = $service->rank();

        self::assertCount(1, $rankings);
        self::assertSame(1.0, $rankings[0]->score);
        self::assertNull($rankings[0]->soonestExpiry);
    }

    public function testLimitCapsTheNumberOfResults(): void
    {
        $ingredient = new Ingredient('Salt');
        $candidates = [];
        $recipesById = [];
        for ($i = 1; $i <= 5; ++$i) {
            $recipe = new Recipe("Recipe $i");
            $recipe->addIngredient($ingredient, Quantity::of('1', Unit::GRAM));
            $this->setId($recipe, $i);
            $recipesById[$i] = $recipe;
            $candidates[] = ['recipeId' => $i, 'totalIngredients' => 1, 'matchedIngredients' => 1, 'soonestExpiry' => null];
        }

        $recipeRepository = $this->createStub(RecipeRepository::class);
        $recipeRepository->method('findRankingCandidates')->willReturn($candidates);
        $recipeRepository->method('find')->willReturnCallback(static fn (int $id) => $recipesById[$id]);

        $coverageCalculator = $this->createStub(PantryCoverageCalculatorInterface::class);
        $coverageCalculator->method('coveragesFor')->willReturn([
            new RecipeIngredientCoverage($ingredient, Quantity::of('1', Unit::GRAM), Quantity::of('1', Unit::GRAM), 1.0),
        ]);

        $service = new RecipeRankingService($recipeRepository, $coverageCalculator);

        self::assertCount(2, $service->rank(limit: 2));
        self::assertCount(5, $service->rank(limit: 10));
    }

    private function setId(object $entity, int $id): void
    {
        $property = new \ReflectionProperty($entity, 'id');
        $property->setValue($entity, $id);
    }
}
