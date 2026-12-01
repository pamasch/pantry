<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Domain\Measurement\Unit;

final class RecipeApiTest extends ApiTestCase
{
    public function testCreateRecipeWithIngredients(): void
    {
        $flour = $this->createIngredient('Flour');
        $milk = $this->createIngredient('Milk');

        $this->jsonRequest('POST', '/api/recipes', [
            'title' => 'Pancakes',
            'servings' => 4,
            'ingredients' => [
                ['ingredientId' => $flour->getId(), 'amount' => '250', 'unit' => 'g'],
                ['ingredientId' => $milk->getId(), 'amount' => '400', 'unit' => 'ml'],
            ],
        ]);

        self::assertSame(201, $this->client->getResponse()->getStatusCode());
        $body = $this->decodeResponse();
        self::assertSame('Pancakes', $body['title']);
        self::assertCount(2, $body['ingredients']);
    }

    public function testRecipeWithNoIngredientsIsRejected(): void
    {
        $this->jsonRequest('POST', '/api/recipes', ['title' => 'Empty', 'ingredients' => []]);

        self::assertSame(422, $this->client->getResponse()->getStatusCode());
    }

    public function testShowUnknownRecipeIs404(): void
    {
        $this->client->request('GET', '/api/recipes/999999');

        self::assertSame(404, $this->client->getResponse()->getStatusCode());
    }

    /**
     * End-to-end proof of the brief's core requirement: a fully-stocked
     * recipe that uses a soon-to-expire ingredient outranks a recipe that
     * is only half covered, via the real DQL ranking query and the real
     * database - no mocks.
     */
    public function testRankingPromotesFullyStockedRecipeUsingSoonToExpireIngredient(): void
    {
        $flour = $this->createIngredient('Flour');
        $milk = $this->createIngredient('Milk');

        $this->createPantryItem($flour, '1', Unit::KILOGRAM, new \DateTimeImmutable('+30 days'));
        $this->createPantryItem($milk, '500', Unit::MILLILITER, new \DateTimeImmutable('+2 days'));

        $this->createRecipe('Pancakes', [
            [$flour, '300', Unit::GRAM],
            [$milk, '400', Unit::MILLILITER],
        ]);
        $this->createRecipe('Bread', [
            [$flour, '2', Unit::KILOGRAM], // only half covered - no milk needed, so no expiry boost either
        ]);

        $this->client->request('GET', '/api/recipes/ranked');

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $body = $this->decodeResponse();

        self::assertSame('Pancakes', $body['recipes'][0]['recipe']['title']);
        self::assertTrue($body['recipes'][0]['isFullyAvailable']);
        self::assertSame('Bread', $body['recipes'][1]['recipe']['title']);
        self::assertFalse($body['recipes'][1]['isFullyAvailable']);
        self::assertGreaterThan($body['recipes'][1]['score'], $body['recipes'][0]['score']);
    }
}
