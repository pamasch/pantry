<?php

declare(strict_types=1);

namespace App\Agent;

use App\Entity\AgentRun;
use App\Entity\Recipe;
use App\Entity\ShoppingList;
use App\Repository\RecipeRepository;
use App\Service\ShoppingListGenerator;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Turns an approved proposal into its only side effect: a shopping list
 * for what the planned recipes still need, built by the same generator
 * as the manual flow. The caller flushes.
 */
final class AgentPlanApprover
{
    public function __construct(
        private readonly RecipeRepository $recipeRepository,
        private readonly ShoppingListGenerator $shoppingListGenerator,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** @throws \DomainException if the run isn't awaiting approval or a recipe was deleted since */
    public function approve(AgentRun $run): ShoppingList
    {
        $proposal = $run->getProposal();
        if (null === $proposal) {
            throw new \DomainException('This run has no proposal to approve.');
        }

        $recipes = array_map(
            fn (int $id): Recipe => $this->recipeRepository->find($id) ?? throw new \DomainException(sprintf('Recipe %d no longer exists.', $id)),
            $proposal['recipeIds'],
        );

        $shoppingList = $this->shoppingListGenerator->generateForRecipes(
            $recipes,
            sprintf('Plan from %s', $run->getCreatedAt()->format('Y-m-d')),
        );
        $run->approve($shoppingList);
        $this->entityManager->persist($shoppingList);

        return $shoppingList;
    }
}
