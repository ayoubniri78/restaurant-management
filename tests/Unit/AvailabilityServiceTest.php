<?php

namespace App\Tests\Unit;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\RecipeItem;
use App\Enum\UnitOfMeasure;
use App\Service\AvailabilityService;
use App\Service\RecipeExpander;
use App\Service\UnitConverter;
use PHPUnit\Framework\TestCase;

class AvailabilityServiceTest extends TestCase
{
    private AvailabilityService $availabilityService;

    protected function setUp(): void
    {
        $this->availabilityService = new AvailabilityService(new RecipeExpander(new UnitConverter()), new UnitConverter());
    }

    public function testDishIsAvailableWhenStockCoversRequirements(): void
    {
        $flour = (new Ingredient())->setName('Farine')->setBaseUnit(UnitOfMeasure::G)->setCurrentStock('1000.0000');

        $dish = (new Dish())->setName('Pain')->setPrice('45.0000');
        $dish->addRecipeItem((new RecipeItem())->setDish($dish)->setIngredient($flour)->setQuantity('120.0000')->setUnit(UnitOfMeasure::G));

        self::assertTrue($this->availabilityService->isDishAvailable($dish, []));
    }

    public function testDishIsAvailableWhenCommittedOpenOrdersLeaveEnoughStock(): void
    {
        $flour = (new Ingredient())->setName('Farine')->setBaseUnit(UnitOfMeasure::G)->setCurrentStock('1000.0000');

        $dish = (new Dish())->setName('Pain')->setPrice('45.0000');
        $dish->addRecipeItem((new RecipeItem())->setDish($dish)->setIngredient($flour)->setQuantity('120.0000')->setUnit(UnitOfMeasure::G));

        self::assertTrue($this->availabilityService->isDishAvailable($dish, ['Farine' => '500.0']));
    }

    public function testDishIsUnavailableWhenCommittedOpenOrdersExceedStock(): void
    {
        $flour = (new Ingredient())->setName('Farine')->setBaseUnit(UnitOfMeasure::G)->setCurrentStock('1000.0000');

        $dish = (new Dish())->setName('Pain')->setPrice('45.0000');
        $dish->addRecipeItem((new RecipeItem())->setDish($dish)->setIngredient($flour)->setQuantity('120.0000')->setUnit(UnitOfMeasure::G));

        self::assertFalse($this->availabilityService->isDishAvailable($dish, ['Farine' => '950.0']));
    }

    public function testDishWithoutRecipeIsRejected(): void
    {
        $dish = (new Dish())->setName('Empty Dish')->setPrice('45.0000');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('BR-01');
        $this->availabilityService->isDishAvailable($dish, []);
    }
}
