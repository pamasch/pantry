<?php

declare(strict_types=1);

namespace App\Controller;

use App\Domain\Measurement\Quantity;
use App\Domain\Recipe\Diet;
use App\Domain\Recipe\RecipeFilter;
use App\Dto\Request\CreateRecipeRequest;
use App\Dto\Request\RankedRecipesQuery;
use App\Entity\Recipe;
use App\Presentation\ApiPresenter;
use App\Repository\IngredientRepository;
use App\Repository\RecipeRepository;
use App\Service\RecipeRankingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/recipes')]
final class RecipeController extends AbstractApiController
{
    #[Route('', methods: ['GET'])]
    public function list(RecipeRepository $repository): JsonResponse
    {
        $recipes = array_map(ApiPresenter::recipe(...), $repository->findBy([], ['title' => 'ASC']));

        return new JsonResponse(['recipes' => $recipes]);
    }

    #[Route('/ranked', methods: ['GET'])]
    public function ranked(
        RecipeRankingService $rankingService,
        #[MapQueryString(validationFailedStatusCode: 422)] ?RankedRecipesQuery $query = null,
    ): JsonResponse {
        $filter = $query?->toFilter() ?? RecipeFilter::none();
        $rankings = array_map(ApiPresenter::recipeRanking(...), $rankingService->rank(filter: $filter));

        return new JsonResponse(['recipes' => $rankings]);
    }

    #[Route('/{id}', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(int $id, RecipeRepository $repository): JsonResponse
    {
        $recipe = $repository->find($id);
        if (null === $recipe) {
            throw new NotFoundHttpException(sprintf('Recipe %d not found.', $id));
        }

        return new JsonResponse(ApiPresenter::recipe($recipe));
    }

    #[Route('', methods: ['POST'])]
    public function create(
        #[MapRequestPayload] CreateRecipeRequest $payload,
        IngredientRepository $ingredientRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $recipe = new Recipe(
            $payload->title,
            $payload->servings,
            $payload->instructions,
            $payload->cookingMinutes,
            Diet::from($payload->diet),
        );

        foreach ($payload->ingredients as $ingredientRequest) {
            $ingredient = $this->findIngredientOrFail($ingredientRepository, $ingredientRequest->ingredientId);
            $recipe->addIngredient($ingredient, Quantity::of($ingredientRequest->amount, $ingredientRequest->unit));
        }

        $entityManager->persist($recipe);
        $entityManager->flush();

        return new JsonResponse(ApiPresenter::recipe($recipe), 201);
    }
}
