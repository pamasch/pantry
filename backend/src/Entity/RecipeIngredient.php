<?php

declare(strict_types=1);

namespace App\Entity;

use App\Domain\Measurement\Quantity;
use Doctrine\ORM\Mapping as ORM;

/**
 * Join entity between Recipe and Ingredient (n:m), carrying the quantity of
 * that ingredient the recipe requires. A plain n:m association can't carry
 * this extra data, hence an explicit join entity rather than a ManyToMany.
 */
#[ORM\Entity]
#[ORM\Table(name: 'recipe_ingredient')]
#[ORM\UniqueConstraint(name: 'uniq_recipe_ingredient', columns: ['recipe_id', 'ingredient_id'])]
class RecipeIngredient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Recipe::class, inversedBy: 'recipeIngredients')]
    #[ORM\JoinColumn(nullable: false)]
    private Recipe $recipe;

    #[ORM\ManyToOne(targetEntity: Ingredient::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Ingredient $ingredient;

    #[ORM\Embedded(class: Quantity::class, columnPrefix: 'quantity_')]
    private Quantity $quantity;

    public function __construct(Recipe $recipe, Ingredient $ingredient, Quantity $quantity)
    {
        $this->recipe = $recipe;
        $this->ingredient = $ingredient;
        $this->quantity = $quantity;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRecipe(): Recipe
    {
        return $this->recipe;
    }

    public function getIngredient(): Ingredient
    {
        return $this->ingredient;
    }

    public function getQuantity(): Quantity
    {
        return $this->quantity;
    }

    public function setQuantity(Quantity $quantity): void
    {
        $this->quantity = $quantity;
    }
}
