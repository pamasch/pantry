<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Domain\Measurement\Unit;

final class ShoppingListApiTest extends ApiTestCase
{
    public function testGenerateListsOnlyWhatIsMissing(): void
    {
        $flour = $this->createIngredient('Flour');
        $milk = $this->createIngredient('Milk');

        $this->createPantryItem($flour, '100', Unit::GRAM); // need 300g -> 200g missing
        $this->createPantryItem($milk, '500', Unit::MILLILITER); // need 400ml -> fully covered

        $recipe = $this->createRecipe('Pancakes', [
            [$flour, '300', Unit::GRAM],
            [$milk, '400', Unit::MILLILITER],
        ]);

        $this->jsonRequest('POST', '/api/shopping-lists/generate', [
            'recipeIds' => [$recipe->getId()],
            'name' => 'Pancakes shopping',
        ]);

        self::assertSame(201, $this->client->getResponse()->getStatusCode());
        $body = $this->decodeResponse();

        self::assertSame('Pancakes shopping', $body['name']);
        self::assertCount(1, $body['items']);
        self::assertSame('Flour', $body['items'][0]['ingredient']['name']);
        self::assertSame('200.000', $body['items'][0]['quantity']['amount']);
    }

    public function testGenerateWithUnknownRecipeIs422(): void
    {
        $this->jsonRequest('POST', '/api/shopping-lists/generate', ['recipeIds' => [999999]]);

        self::assertSame(422, $this->client->getResponse()->getStatusCode());
    }

    public function testShowUnknownShoppingListIs404(): void
    {
        $this->client->request('GET', '/api/shopping-lists/999999');

        self::assertSame(404, $this->client->getResponse()->getStatusCode());
    }
}
