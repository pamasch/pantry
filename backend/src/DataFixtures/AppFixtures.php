<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Domain\Measurement\Quantity;
use App\Domain\Measurement\Unit;
use App\Domain\Recipe\Diet;
use App\Entity\Ingredient;
use App\Entity\PantryItem;
use App\Entity\Recipe;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Sample data for local development (`php bin/console doctrine:fixtures:load`):
 * a small pantry and a couple of recipes chosen so the ranking and
 * shopping-list features have something interesting to show -
 * Pancakes is fully stocked and uses soon-to-expire milk, Lasagna is
 * missing most of its ingredients.
 */
final class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $flour = new Ingredient('Flour', 'Baking');
        $milk = new Ingredient('Milk', 'Dairy');
        $eggs = new Ingredient('Eggs', 'Dairy');
        $butter = new Ingredient('Butter', 'Dairy');
        $pasta = new Ingredient('Pasta sheets', 'Grains');
        $groundBeef = new Ingredient('Ground beef', 'Meat');
        $tomatoSauce = new Ingredient('Tomato sauce', 'Canned');

        foreach ([$flour, $milk, $eggs, $butter, $pasta, $groundBeef, $tomatoSauce] as $ingredient) {
            $manager->persist($ingredient);
        }

        $today = new \DateTimeImmutable();

        $manager->persist(new PantryItem($flour, Quantity::of('1.5', Unit::KILOGRAM), $today->modify('+30 days')));
        $manager->persist(new PantryItem($milk, Quantity::of('750', Unit::MILLILITER), $today->modify('+2 days')));
        $manager->persist(new PantryItem($eggs, Quantity::of('8', Unit::PIECE), $today->modify('+14 days')));
        $manager->persist(new PantryItem($butter, Quantity::of('200', Unit::GRAM), $today->modify('+20 days')));
        $manager->persist(new PantryItem($tomatoSauce, Quantity::of('400', Unit::GRAM), $today->modify('+180 days')));

        $pancakes = new Recipe('Pancakes', servings: 4, instructions: 'Whisk, rest 10 min, fry until golden on both sides.', cookingMinutes: 25, diet: Diet::VEGETARIAN);
        $pancakes->addIngredient($flour, Quantity::of('250', Unit::GRAM));
        $pancakes->addIngredient($milk, Quantity::of('400', Unit::MILLILITER));
        $pancakes->addIngredient($eggs, Quantity::of('2', Unit::PIECE));
        $pancakes->addIngredient($butter, Quantity::of('30', Unit::GRAM));
        $manager->persist($pancakes);

        $lasagna = new Recipe('Lasagna', servings: 6, instructions: 'Layer pasta, sauce and beef; bake 40 min at 180C.', cookingMinutes: 70);
        $lasagna->addIngredient($pasta, Quantity::of('500', Unit::GRAM));
        $lasagna->addIngredient($groundBeef, Quantity::of('600', Unit::GRAM));
        $lasagna->addIngredient($tomatoSauce, Quantity::of('700', Unit::GRAM));
        $manager->persist($lasagna);

        $manager->flush();
    }
}
