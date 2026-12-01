<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Domain\Measurement\Quantity;
use App\Domain\Measurement\Unit;
use App\Domain\Recipe\Diet;
use App\Entity\Ingredient;
use App\Entity\Recipe;

final class RecipeFilterApiTest extends ApiTestCase
{
    public function testCreateRecipeStoresCookingTimeAndDiet(): void
    {
        $flour = $this->createIngredient('Flour');

        $this->jsonRequest('POST', '/api/recipes', [
            'title' => 'Flatbread',
            'cookingMinutes' => 20,
            'diet' => 'vegan',
            'ingredients' => [['ingredientId' => $flour->getId(), 'amount' => '300', 'unit' => 'g']],
        ]);

        self::assertSame(201, $this->client->getResponse()->getStatusCode());
        $recipe = $this->decodeResponse();
        self::assertSame(20, $recipe['cookingMinutes']);
        self::assertSame('vegan', $recipe['diet']);
    }

    public function testRecipeWithoutDietDefaultsToOmnivore(): void
    {
        $flour = $this->createIngredient('Flour');

        $this->jsonRequest('POST', '/api/recipes', [
            'title' => 'Bread',
            'ingredients' => [['ingredientId' => $flour->getId(), 'amount' => '500', 'unit' => 'g']],
        ]);

        $recipe = $this->decodeResponse();
        self::assertSame('omnivore', $recipe['diet']);
        self::assertNull($recipe['cookingMinutes']);
    }

    public function testUnknownDietIsRejected(): void
    {
        $flour = $this->createIngredient('Flour');

        $this->jsonRequest('POST', '/api/recipes', [
            'title' => 'Mystery',
            'diet' => 'paleo',
            'ingredients' => [['ingredientId' => $flour->getId(), 'amount' => '1', 'unit' => 'g']],
        ]);

        self::assertSame(422, $this->client->getResponse()->getStatusCode());
        self::assertSame('diet', $this->decodeResponse()['error']['violations'][0]['field']);
    }

    public function testRankingFiltersByDietAndMaximumCookingTime(): void
    {
        $flour = $this->createIngredient('Flour');
        $this->persistRecipe('Vegan flatbread', $flour, 20, Diet::VEGAN);
        $this->persistRecipe('Cheese pie', $flour, 25, Diet::VEGETARIAN);
        $this->persistRecipe('Slow vegetarian stew', $flour, 90, Diet::VEGETARIAN);
        $this->persistRecipe('Meat pie', $flour, 25, Diet::OMNIVORE);
        $this->persistRecipe('Untimed veggie bake', $flour, null, Diet::VEGETARIAN);

        $this->client->request('GET', '/api/recipes/ranked?diet=vegetarian&maxMinutes=30');

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $titles = array_map(static fn (array $r): string => $r['recipe']['title'], $this->decodeResponse()['recipes']);
        sort($titles);
        // Vegan counts as vegetarian; too slow, meat and unknown time are excluded.
        self::assertSame(['Cheese pie', 'Vegan flatbread'], $titles);
    }

    public function testInvalidRankingFilterIs422WithFieldViolations(): void
    {
        $this->client->request('GET', '/api/recipes/ranked?diet=paleo&maxMinutes=-5');

        self::assertSame(422, $this->client->getResponse()->getStatusCode());
        $fields = array_column($this->decodeResponse()['error']['violations'], 'field');
        sort($fields);
        self::assertSame(['diet', 'maxMinutes'], $fields);
    }

    private function persistRecipe(string $title, Ingredient $ingredient, ?int $minutes, Diet $diet): void
    {
        $recipe = new Recipe($title, cookingMinutes: $minutes, diet: $diet);
        $recipe->addIngredient($ingredient, Quantity::of('100', Unit::GRAM));
        $this->em->persist($recipe);
        $this->em->flush();
    }
}
