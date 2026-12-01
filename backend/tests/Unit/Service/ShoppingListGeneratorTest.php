<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Domain\Measurement\Quantity;
use App\Domain\Measurement\Unit;
use App\Domain\Recipe\RecipeIngredientCoverage;
use App\Entity\Ingredient;
use App\Entity\Recipe;
use App\Service\PantryCoverageCalculatorInterface;
use App\Service\ShoppingListGenerator;
use PHPUnit\Framework\TestCase;

final class ShoppingListGeneratorTest extends TestCase
{
    public function testOnlyUnsatisfiedIngredientsAreAddedToTheList(): void
    {
        $flour = new Ingredient('Flour');
        $this->setId($flour, 1);
        $milk = new Ingredient('Milk');
        $this->setId($milk, 2);

        $recipe = new Recipe('Pancakes');
        $recipe->addIngredient($flour, Quantity::of('300', Unit::GRAM));
        $recipe->addIngredient($milk, Quantity::of('400', Unit::MILLILITER));

        $coverageCalculator = $this->createStub(PantryCoverageCalculatorInterface::class);
        $coverageCalculator->method('coveragesFor')->willReturn([
            new RecipeIngredientCoverage($flour, Quantity::of('300', Unit::GRAM), Quantity::of('100', Unit::GRAM), 0.333),
            new RecipeIngredientCoverage($milk, Quantity::of('400', Unit::MILLILITER), Quantity::of('500', Unit::MILLILITER), 1.25),
        ]);

        $generator = new ShoppingListGenerator($coverageCalculator);
        $shoppingList = $generator->generateForRecipe($recipe, 'Pancakes shopping');

        $items = $shoppingList->getItems();
        self::assertCount(1, $items, 'Milk is fully covered and must not appear on the list.');
        $item = $items->first();
        self::assertNotFalse($item);
        self::assertSame('Flour', $item->getIngredient()->getName());
        self::assertTrue($item->getQuantity()->equals(Quantity::of('200', Unit::GRAM)));
        self::assertSame('Pancakes shopping', $shoppingList->getName());
    }

    public function testMissingAmountsAreMergedAcrossRecipesForTheSameIngredient(): void
    {
        $flour = new Ingredient('Flour');
        $this->setId($flour, 1);

        $pancakes = new Recipe('Pancakes');
        $pancakes->addIngredient($flour, Quantity::of('300', Unit::GRAM));

        $bread = new Recipe('Bread');
        $bread->addIngredient($flour, Quantity::of('500', Unit::GRAM));

        $coverageCalculator = $this->createStub(PantryCoverageCalculatorInterface::class);
        $coverageCalculator->method('coveragesFor')->willReturnMap([
            [$pancakes, [new RecipeIngredientCoverage($flour, Quantity::of('300', Unit::GRAM), Quantity::zero(Unit::GRAM), 0.0)]],
            [$bread, [new RecipeIngredientCoverage($flour, Quantity::of('500', Unit::GRAM), Quantity::zero(Unit::GRAM), 0.0)]],
        ]);

        $generator = new ShoppingListGenerator($coverageCalculator);
        $shoppingList = $generator->generateForRecipes([$pancakes, $bread], 'Combined shopping');

        $items = $shoppingList->getItems();
        self::assertCount(1, $items, 'Both recipes are missing flour; it must be merged into one line.');
        $item = $items->first();
        self::assertNotFalse($item);
        self::assertTrue($item->getQuantity()->equals(Quantity::of('800', Unit::GRAM)));
    }

    public function testFullyStockedRecipeProducesAnEmptyList(): void
    {
        $salt = new Ingredient('Salt');
        $this->setId($salt, 1);
        $recipe = new Recipe('Soup');
        $recipe->addIngredient($salt, Quantity::of('5', Unit::GRAM));

        $coverageCalculator = $this->createStub(PantryCoverageCalculatorInterface::class);
        $coverageCalculator->method('coveragesFor')->willReturn([
            new RecipeIngredientCoverage($salt, Quantity::of('5', Unit::GRAM), Quantity::of('100', Unit::GRAM), 20.0),
        ]);

        $generator = new ShoppingListGenerator($coverageCalculator);
        $shoppingList = $generator->generateForRecipe($recipe);

        self::assertCount(0, $shoppingList->getItems());
    }

    private function setId(object $entity, int $id): void
    {
        $property = new \ReflectionProperty($entity, 'id');
        $property->setValue($entity, $id);
    }
}
