<?php

declare(strict_types=1);

namespace App\Dto\Request;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateRecipeRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 160)]
    public string $title = '';

    #[Assert\Positive]
    public int $servings = 1;

    public ?string $instructions = null;

    /**
     * @var RecipeIngredientRequest[]
     */
    #[Assert\Valid]
    #[Assert\Count(min: 1, minMessage: 'A recipe needs at least one ingredient.')]
    public array $ingredients = [];
}
