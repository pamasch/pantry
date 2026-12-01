<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Request\GenerateShoppingListRequest;
use App\Presentation\ApiPresenter;
use App\Repository\RecipeRepository;
use App\Repository\ShoppingListRepository;
use App\Service\ShoppingListGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/shopping-lists')]
final class ShoppingListController extends AbstractApiController
{
    #[Route('/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, ShoppingListRepository $repository): JsonResponse
    {
        $shoppingList = $repository->find($id);
        if (null === $shoppingList) {
            throw new NotFoundHttpException(sprintf('Shopping list %d not found.', $id));
        }

        return new JsonResponse(ApiPresenter::shoppingList($shoppingList));
    }

    #[Route('/generate', methods: ['POST'])]
    public function generate(
        #[MapRequestPayload] GenerateShoppingListRequest $payload,
        RecipeRepository $recipeRepository,
        ShoppingListGenerator $generator,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $recipes = [];
        foreach ($payload->recipeIds as $recipeId) {
            $recipe = $recipeRepository->find($recipeId);
            if (null === $recipe) {
                throw new UnprocessableEntityHttpException(sprintf('Recipe %d not found.', $recipeId));
            }
            $recipes[] = $recipe;
        }

        $shoppingList = $generator->generateForRecipes(
            $recipes,
            $payload->name ?? sprintf('Shopping list - %s', (new \DateTimeImmutable())->format('Y-m-d')),
        );

        $entityManager->persist($shoppingList);
        $entityManager->flush();

        return new JsonResponse(ApiPresenter::shoppingList($shoppingList), 201);
    }
}
