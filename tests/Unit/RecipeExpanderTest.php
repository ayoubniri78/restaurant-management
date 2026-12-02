<?php

namespace App\Tests\Unit;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\Preparation;
use App\Entity\RecipeItem;
use App\Enum\UnitOfMeasure;
use App\Service\RecipeExpander;
use App\Service\UnitConverter;
use PHPUnit\Framework\TestCase;

class RecipeExpanderTest extends TestCase
{
    private RecipeExpander $expander;

    protected function setUp(): void
    {
        $this->expander = new RecipeExpander(new UnitConverter());
    }

    public function testExpandsDishWithNestedPreparation(): void
    {
        $flour = (new Ingredient())->setName('Flour')->setBaseUnit(UnitOfMeasure::G);
        $water = (new Ingredient())->setName('Water')->setBaseUnit(UnitOfMeasure::ML);

        $dough = (new Preparation())->setName('Dough')->setYieldQuantity('1000')->setYieldUnit(UnitOfMeasure::G);
        $dough->addRecipeItem((new RecipeItem())->setPreparation($dough)->setIngredient($flour)->setQuantity('700')->setUnit(UnitOfMeasure::G));
        $dough->addRecipeItem((new RecipeItem())->setPreparation($dough)->setIngredient($water)->setQuantity('300')->setUnit(UnitOfMeasure::ML));

        $dish = (new Dish())->setName('Bread');
        $dish->addRecipeItem((new RecipeItem())->setDish($dish)->setSubPreparation($dough)->setQuantity('200')->setUnit(UnitOfMeasure::G));

        $expanded = $this->expander->expandDish($dish);
        $map = [];
        foreach ($expanded as $row) {
            $map[$row['ingredient']->getName()] = $row['quantity'];
        }

        self::assertSame('140.0000', $map['Flour']);
        self::assertSame('60.0000', $map['Water']);
    }

    public function testDetectsCycle(): void
    {
        $a = (new Preparation())->setName('A')->setYieldQuantity('1')->setYieldUnit(UnitOfMeasure::KG);
        $b = (new Preparation())->setName('B')->setYieldQuantity('1')->setYieldUnit(UnitOfMeasure::KG);

        $a->addRecipeItem((new RecipeItem())->setPreparation($a)->setSubPreparation($b)->setQuantity('1')->setUnit(UnitOfMeasure::KG));
        $b->addRecipeItem((new RecipeItem())->setPreparation($b)->setSubPreparation($a)->setQuantity('1')->setUnit(UnitOfMeasure::KG));

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('BR-15');
        $this->expander->expandPreparation($a);
    }

    public function testRejectsIncompatibleUnit(): void
    {
        $milk = (new Ingredient())->setName('Milk')->setBaseUnit(UnitOfMeasure::ML);
        $dish = (new Dish())->setName('Bad');
        $dish->addRecipeItem((new RecipeItem())->setDish($dish)->setIngredient($milk)->setQuantity('1')->setUnit(UnitOfMeasure::KG));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('BR-03');
        $this->expander->expandDish($dish);
    }
}
