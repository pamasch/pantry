<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\RouterInterface;

/**
 * GET /api: lists the API's endpoints, read from the router so the list
 * can't drift out of sync with the actual #[Route] attributes.
 */
final class ApiIndexController
{
    #[Route('/api', methods: ['GET'])]
    public function __invoke(RouterInterface $router): JsonResponse
    {
        $endpoints = [];
        foreach ($router->getRouteCollection() as $route) {
            $path = $route->getPath();
            if ('/api' === $path || !str_starts_with($path, '/api/')) {
                continue;
            }
            foreach ($route->getMethods() as $method) {
                $endpoints[] = ['method' => $method, 'path' => $path];
            }
        }

        usort($endpoints, static fn (array $a, array $b): int => [$a['path'], $a['method']] <=> [$b['path'], $b['method']]);

        $response = new JsonResponse(['name' => 'Pantry API', 'endpoints' => $endpoints]);
        // Meant to be opened in a browser, so keep it readable.
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | \JSON_UNESCAPED_SLASHES | \JSON_PRETTY_PRINT);

        return $response;
    }
}
