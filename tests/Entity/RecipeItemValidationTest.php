<?php

namespace App\Tests\Entity;

use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\RecipeItem;
use App\Enum\UnitOfMeasure;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class RecipeItemValidationTest extends KernelTestCase
{
    public function testRejectsNonPositiveQuantity(): void
    {
        self::bootKernel();
        $validator = static::getContainer()->get(ValidatorInterface::class);

        $item = (new RecipeItem())
            ->setDish(new Dish())
            ->setIngredient((new Ingredient())->setBaseUnit(UnitOfMeasure::G))
            ->setUnit(UnitOfMeasure::G)
            ->setQuantity('0');

        $violations = $validator->validate($item);
        self::assertGreaterThan(0, count($violations));
        self::assertStringContainsString('BR-02', (string) $violations);
    }
}
