<?php

declare(strict_types=1);

namespace App\Dto\Request;

use Symfony\Component\Validator\Constraints as Assert;

final class GenerateShoppingListRequest
{
    /**
     * @var int[]
     */
    #[Assert\NotNull]
    #[Assert\Count(min: 1, minMessage: 'Select at least one recipe.')]
    #[Assert\All([new Assert\Positive()])]
    public array $recipeIds = [];

    #[Assert\Length(max: 160)]
    public ?string $name = null;
}
