<?php

namespace App\Tests\Unit;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\RecipeItem;
use App\Enum\UnitOfMeasure;
use App\Service\CostCalculator;
use App\Service\RecipeExpander;
use App\Service\UnitConverter;
use PHPUnit\Framework\TestCase;

class CostCalculatorTest extends TestCase
{
    private CostCalculator $costCalculator;

    protected function setUp(): void
    {
        $this->costCalculator = new CostCalculator(new RecipeExpander(new UnitConverter()), new UnitConverter());
    }

    public function testCalculatesDishCostFromCmup(): void
    {
        $flour = (new Ingredient())->setName('Farine')->setBaseUnit(UnitOfMeasure::G)->setAvgUnitCost('0.0030');
        $oliveOil = (new Ingredient())->setName('Huile d\'olive')->setBaseUnit(UnitOfMeasure::ML)->setAvgUnitCost('0.0150');

        $dish = (new Dish())->setName('Test Dish')->setPrice('45.0000');
        $dish->addRecipeItem((new RecipeItem())->setDish($dish)->setIngredient($flour)->setQuantity('120.0000')->setUnit(UnitOfMeasure::G));
        $dish->addRecipeItem((new RecipeItem())->setDish($dish)->setIngredient($oliveOil)->setQuantity('10.0000')->setUnit(UnitOfMeasure::ML));

        self::assertSame('0.5100', $this->costCalculator->calculateCost($dish));
    }

    public function testCalculatesGrossMarginAsPriceMinusCost(): void
    {
        $flour = (new Ingredient())->setName('Farine')->setBaseUnit(UnitOfMeasure::G)->setAvgUnitCost('0.0030');

        $dish = (new Dish())->setName('Test Dish')->setPrice('45.0000');
        $dish->addRecipeItem((new RecipeItem())->setDish($dish)->setIngredient($flour)->setQuantity('120.0000')->setUnit(UnitOfMeasure::G));

        self::assertSame('44.6400', $this->costCalculator->calculateGrossMargin($dish));
    }

    public function testCalculatesMarginPercentFromMarginAndPrice(): void
    {
        $flour = (new Ingredient())->setName('Farine')->setBaseUnit(UnitOfMeasure::G)->setAvgUnitCost('0.0030');

        $dish = (new Dish())->setName('Test Dish')->setPrice('45.0000');
        $dish->addRecipeItem((new RecipeItem())->setDish($dish)->setIngredient($flour)->setQuantity('120.0000')->setUnit(UnitOfMeasure::G));

        self::assertSame('99.20', $this->costCalculator->calculateMarginPercent($dish));
    }

    public function testDishWithoutRecipeIsRejected(): void
    {
        $dish = (new Dish())->setName('Empty Dish')->setPrice('45.0000');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('BR-01');
        $this->costCalculator->calculateCost($dish);
    }
}
