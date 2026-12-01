<?php

declare(strict_types=1);

namespace App\Tests\Api;

final class IngredientApiTest extends ApiTestCase
{
    public function testCreateAndListIngredient(): void
    {
        $this->jsonRequest('POST', '/api/ingredients', ['name' => 'Flour', 'category' => 'Baking']);

        self::assertSame(201, $this->client->getResponse()->getStatusCode());
        $created = $this->decodeResponse();
        self::assertSame('Flour', $created['name']);
        self::assertSame('Baking', $created['category']);
        self::assertIsInt($created['id']);

        $this->client->request('GET', '/api/ingredients');
        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $list = $this->decodeResponse();
        self::assertCount(1, $list['ingredients']);
        self::assertSame('Flour', $list['ingredients'][0]['name']);
    }

    public function testBlankNameIsRejectedWithFieldLevelViolation(): void
    {
        $this->jsonRequest('POST', '/api/ingredients', ['name' => '']);

        self::assertSame(422, $this->client->getResponse()->getStatusCode());
        $body = $this->decodeResponse();
        self::assertSame('name', $body['error']['violations'][0]['field']);
    }
}
