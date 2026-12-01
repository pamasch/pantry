<?php

declare(strict_types=1);

namespace App\Dto\Request;

use App\Domain\Recipe\Diet;
use Symfony\Component\Validator\Constraints as Assert;

final class CreateRecipeRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 160)]
    public string $title = '';

    #[Assert\Positive]
    public int $servings = 1;

    public ?string $instructions = null;

    #[Assert\Positive]
    public ?int $cookingMinutes = null;

    #[Assert\Choice(callback: [Diet::class, 'values'])]
    public string $diet = 'omnivore';

    /**
     * @var RecipeIngredientRequest[]
     */
    #[Assert\Valid]
    #[Assert\Count(min: 1, minMessage: 'A recipe needs at least one ingredient.')]
    public array $ingredients = [];
}
