<?php

namespace App\Tests\Unit;

use App\Entity\Dish;
use App\Entity\ExternalProduct;
use App\Entity\Ingredient;
use App\Entity\Preparation;
use App\Entity\RecipeItem;
use App\Enum\AllergenStatus;
use App\Enum\UnitOfMeasure;
use App\Service\AllergenService;
use PHPUnit\Framework\TestCase;

class AllergenServiceTest extends TestCase
{
    private AllergenService $service;

    protected function setUp(): void
    {
        $this->service = new AllergenService();
    }

    /**
     * @param list<string>|null $manualAllergens
     */
    private function ingredient(string $name, ?array $manualAllergens = null, ?ExternalProduct $product = null): Ingredient
    {
        $ingredient = (new Ingredient())
            ->setName($name)
            ->setBaseUnit(UnitOfMeasure::G);

        if (null !== $manualAllergens) {
            $ingredient->setManualAllergens($manualAllergens);
        }
        if (null !== $product) {
            $ingredient->setExternalProduct($product);
        }

        return $ingredient;
    }

    /**
     * @param list<string> $allergens
     */
    private function product(array $allergens, AllergenStatus $status = AllergenStatus::KNOWN): ExternalProduct
    {
        return (new ExternalProduct())
            ->setBarcode('3017620422003')
            ->setName('Test product')
            ->setAllergens($allergens)
            ->setAllergenStatus($status);
    }

    private function preparation(string $name): Preparation
    {
        return (new Preparation())
            ->setName($name)
            ->setYieldQuantity('1.0000')
            ->setYieldUnit(UnitOfMeasure::G);
    }

    public function testIngredientWithoutDataIsUnknown(): void
    {
        $report = $this->service->ingredientAllergens($this->ingredient('Farine'));

        self::assertSame(AllergenStatus::UNKNOWN, $report['status']);
        self::assertSame([], $report['allergens']);
    }

    public function testOffAndManualAllergensAreMerged(): void
    {
        $ingredient = $this->ingredient('Lait', ['noix'], $this->product(['en:milk']));

        $report = $this->service->ingredientAllergens($ingredient);

        self::assertSame(['Milk', 'Noix'], $report['allergens']);
        self::assertSame(AllergenStatus::KNOWN, $report['status']);
    }

    public function testManualOverrideMakesAnUnknownOffProductKnown(): void
    {
        $ingredient = $this->ingredient('Lait', ['lait'], $this->product([], AllergenStatus::UNKNOWN));

        $report = $this->service->ingredientAllergens($ingredient);

        self::assertSame(['Lait'], $report['allergens']);
        self::assertSame(AllergenStatus::KNOWN, $report['status']);
    }

    public function testKnownOffProductWithEmptyTagsIsStillUnknown(): void
    {
        $ingredient = $this->ingredient('Lait', null, $this->product([], AllergenStatus::KNOWN));

        $report = $this->service->ingredientAllergens($ingredient);

        self::assertSame([], $report['allergens']);
        self::assertSame(AllergenStatus::UNKNOWN, $report['status']);
    }

    public function testManualDeclarationOfNoAllergenIsKnownAndEmpty(): void
    {
        $ingredient = $this->ingredient('Sel', []);

        $report = $this->service->ingredientAllergens($ingredient);

        self::assertSame([], $report['allergens']);
        self::assertSame(AllergenStatus::KNOWN, $report['status']);
    }

    public function testExplicitNoAllergenDeclarationOverridesAnUnknownProduct(): void
    {
        $ingredient = $this->ingredient('Farine', [], $this->product([], AllergenStatus::UNKNOWN));

        $report = $this->service->ingredientAllergens($ingredient);

        self::assertSame([], $report['allergens']);
        self::assertSame(AllergenStatus::KNOWN, $report['status']);
    }

    public function testTagsAreNormalizedDeduplicatedAndNoneIsIgnored(): void
    {
        $ingredient = $this->ingredient(
            'Lait',
            ['Milk', 'noix_de_coco', 'none'],
            $this->product(['en:milk', 'en:soya', 'en:none']),
        );

        $report = $this->service->ingredientAllergens($ingredient);

        self::assertSame(['Milk', 'Soya', 'Noix de coco'], $report['allergens']);
        self::assertSame(AllergenStatus::KNOWN, $report['status']);
    }

    public function testDishAllergensAreTheUnionOfIngredientsThroughPreparations(): void
    {
        $milk = $this->ingredient('Lait', null, $this->product(['en:milk']));
        $flour = $this->ingredient('Farine', ['gluten']);

        $sauce = $this->preparation('Sauce');
        $sauce->addRecipeItem((new RecipeItem())->setIngredient($flour)->setQuantity('1')->setUnit(UnitOfMeasure::G));

        $dish = (new Dish())->setName('Plat test');
        $dish->addRecipeItem((new RecipeItem())->setIngredient($milk)->setQuantity('1')->setUnit(UnitOfMeasure::G));
        $dish->addRecipeItem((new RecipeItem())->setSubPreparation($sauce)->setQuantity('1')->setUnit(UnitOfMeasure::G));

        $report = $this->service->dishAllergens($dish);

        self::assertSame(['Milk', 'Gluten'], $report['allergens']);
        self::assertFalse($report['incomplete']);
        self::assertSame([], $report['unknownComponents']);
    }

    public function testDishWithUnknownIngredientIsIncomplete(): void
    {
        $known = $this->ingredient('Lait', ['lait']);
        $unknown = $this->ingredient('Farine');

        $dish = (new Dish())->setName('Plat test');
        $dish->addRecipeItem((new RecipeItem())->setIngredient($known)->setQuantity('1')->setUnit(UnitOfMeasure::G));
        $dish->addRecipeItem((new RecipeItem())->setIngredient($unknown)->setQuantity('1')->setUnit(UnitOfMeasure::G));

        $report = $this->service->dishAllergens($dish);

        self::assertSame(['Lait'], $report['allergens']);
        self::assertTrue($report['incomplete']);
        self::assertSame(['Farine'], $report['unknownComponents']);
    }

    public function testDishWithoutRecipeIsIncomplete(): void
    {
        $report = $this->service->dishAllergens((new Dish())->setName('Plat vide'));

        self::assertSame([], $report['allergens']);
        self::assertTrue($report['incomplete']);
        self::assertSame([], $report['unknownComponents']);
    }

    public function testDishWithEmptyPreparationIsIncomplete(): void
    {
        $preparation = $this->preparation('Sauce vide');

        $dish = (new Dish())->setName('Plat test');
        $dish->addRecipeItem((new RecipeItem())->setSubPreparation($preparation)->setQuantity('1')->setUnit(UnitOfMeasure::G));

        $report = $this->service->dishAllergens($dish);

        self::assertSame([], $report['allergens']);
        self::assertTrue($report['incomplete']);
        self::assertSame(['Sauce vide'], $report['unknownComponents']);
    }

    public function testCycleIsReportedAsIncompleteWithoutLooping(): void
    {
        $first = $this->preparation('Préparation A');
        $second = $this->preparation('Préparation B');
        $first->addRecipeItem((new RecipeItem())->setSubPreparation($second)->setQuantity('1')->setUnit(UnitOfMeasure::G));
        $second->addRecipeItem((new RecipeItem())->setSubPreparation($first)->setQuantity('1')->setUnit(UnitOfMeasure::G));

        $dish = (new Dish())->setName('Plat test');
        $dish->addRecipeItem((new RecipeItem())->setSubPreparation($first)->setQuantity('1')->setUnit(UnitOfMeasure::G));

        $report = $this->service->dishAllergens($dish);

        self::assertTrue($report['incomplete']);
        self::assertContains('Préparation A', $report['unknownComponents']);
    }
}
