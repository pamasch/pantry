<?php

declare(strict_types=1);

namespace App\Tests\Api;

final class ApiIndexTest extends ApiTestCase
{
    public function testIndexListsEndpoints(): void
    {
        $this->client->request('GET', '/api');

        self::assertSame(200, $this->client->getResponse()->getStatusCode());
        $endpoints = $this->decodeResponse()['endpoints'];
        self::assertContains(['method' => 'GET', 'path' => '/api/recipes/ranked'], $endpoints);
        self::assertContains(['method' => 'POST', 'path' => '/api/shopping-lists/generate'], $endpoints);
        self::assertNotContains(['method' => 'GET', 'path' => '/api'], $endpoints);
    }
}
