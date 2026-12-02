<?php

namespace App\Tests\Unit;

use App\Entity\ExternalProduct;
use App\Entity\Ingredient;
use App\Enum\AllergenStatus;
use App\Enum\UnitOfMeasure;
use App\Exception\OpenFoodFactsException;
use App\Repository\ExternalProductRepository;
use App\Service\IngredientAllergenManager;
use App\Service\OpenFoodFactsClient;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class IngredientAllergenManagerTest extends TestCase
{
    private OpenFoodFactsClient $client;
    private ExternalProductRepository $externalProducts;
    private EntityManagerInterface $em;
    private IngredientAllergenManager $manager;

    protected function setUp(): void
    {
        $this->client = $this->createMock(OpenFoodFactsClient::class);
        $this->externalProducts = $this->createMock(ExternalProductRepository::class);
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->manager = new IngredientAllergenManager($this->client, $this->externalProducts, $this->em);
    }

    private function ingredient(): Ingredient
    {
        return (new Ingredient())->setName('Lait')->setBaseUnit(UnitOfMeasure::ML);
    }

    /**
     * @param list<string> $allergens
     */
    private function product(array $allergens, AllergenStatus $status = AllergenStatus::KNOWN): ExternalProduct
    {
        return (new ExternalProduct())
            ->setBarcode('3017620422003')
            ->setName('Nutella')
            ->setAllergens($allergens)
            ->setAllergenStatus($status)
            ->setFetchedAt(new \DateTimeImmutable());
    }

    public function testManualAllergensAreSavedWithoutLookup(): void
    {
        $ingredient = $this->ingredient();
        $this->client->expects(self::never())->method('lookup');

        $result = $this->manager->update($ingredient, null, 'Lait, noix');

        self::assertSame(['Lait', 'Noix'], $ingredient->getManualAllergens());
        self::assertSame('success', $result['type']);
        self::assertNull($ingredient->getExternalProduct());
    }

    public function testParseSplitsDeduplicatesAndIgnoresNone(): void
    {
        $ingredient = $this->ingredient();

        $this->manager->update($ingredient, '', '  lait , LAIT; none
        aucun , noix de   coco ,');

        self::assertSame(['Lait', 'Noix de coco'], $ingredient->getManualAllergens());
    }

    public function testEmptyManualListIsStoredAsUnknown(): void
    {
        $ingredient = $this->ingredient()->setManualAllergens(['Lait']);

        $this->manager->update($ingredient, '', '   ');

        self::assertNull($ingredient->getManualAllergens());
    }

    public function testNoAllergenCheckboxStoresAnExplicitEmptyDeclaration(): void
    {
        $ingredient = $this->ingredient();

        $result = $this->manager->update($ingredient, null, null, true);

        self::assertSame([], $ingredient->getManualAllergens());
        self::assertSame('success', $result['type']);
    }

    public function testNoAllergenCheckboxCannotBeCombinedWithAList(): void
    {
        $ingredient = $this->ingredient();

        $result = $this->manager->update($ingredient, null, 'Lait', true);

        self::assertNull($ingredient->getManualAllergens());
        self::assertSame('error', $result['type']);
        self::assertStringContainsString('pas les deux', $result['message']);
    }

    public function testNewProductSheetIsPersistedAndLinked(): void
    {
        $ingredient = $this->ingredient();
        $product = $this->product(['en:milk']);
        $this->client->method('lookup')->with('3017620422003')->willReturn($product);
        $this->externalProducts->method('findOneBy')->willReturn(null);
        $this->em->expects(self::once())->method('persist')->with($product);

        $result = $this->manager->update($ingredient, '3017620422003', null);

        self::assertSame($product, $ingredient->getExternalProduct());
        self::assertSame('success', $result['type']);
    }

    public function testExistingProductSheetIsUpdatedInsteadOfDuplicated(): void
    {
        $ingredient = $this->ingredient();
        $existing = (new ExternalProduct())->setBarcode('3017620422003')->setName('Old name');
        $this->client->method('lookup')->willReturn($this->product(['en:milk', 'en:nuts']));
        $this->externalProducts->method('findOneBy')->with(['barcode' => '3017620422003'])->willReturn($existing);
        $this->em->expects(self::never())->method('persist');

        $this->manager->update($ingredient, '3017620422003', null);

        self::assertSame($existing, $ingredient->getExternalProduct());
        self::assertSame('Nutella', $existing->getName());
        self::assertSame(['en:milk', 'en:nuts'], $existing->getAllergens());
        self::assertSame(AllergenStatus::KNOWN, $existing->getAllergenStatus());
    }

    public function testUnknownAllergensOnAFoundProductGiveAWarning(): void
    {
        $ingredient = $this->ingredient();
        $this->client->method('lookup')->willReturn($this->product([], AllergenStatus::UNKNOWN));
        $this->externalProducts->method('findOneBy')->willReturn(null);

        $result = $this->manager->update($ingredient, '3017620422003', null);

        self::assertSame('warning', $result['type']);
        self::assertSame(AllergenStatus::UNKNOWN, $ingredient->getExternalProduct()?->getAllergenStatus());
    }

    public function testNotFoundProductKeepsManualAllergens(): void
    {
        $ingredient = $this->ingredient();
        $this->client->method('lookup')->willReturn(null);

        $result = $this->manager->update($ingredient, '00000000', 'Lait');

        self::assertSame(['Lait'], $ingredient->getManualAllergens());
        self::assertNull($ingredient->getExternalProduct());
        self::assertSame('warning', $result['type']);
    }

    public function testApiFailureKeepsManualAllergensAndReturnsAnError(): void
    {
        $ingredient = $this->ingredient()->setExternalProduct($this->product(['en:milk']));
        $this->client->method('lookup')->willThrowException(new OpenFoodFactsException('down'));

        $result = $this->manager->update($ingredient, '3017620422003', 'Noix');

        self::assertSame(['Noix'], $ingredient->getManualAllergens());
        self::assertSame('error', $result['type']);
        self::assertStringContainsString('indisponible', $result['message']);
    }

    public function testInvalidBarcodeReturnsAnErrorWithoutCallingTheApi(): void
    {
        $ingredient = $this->ingredient();
        $this->client->expects(self::once())->method('lookup')->willThrowException(new \InvalidArgumentException());

        $result = $this->manager->update($ingredient, 'abc', 'Lait');

        self::assertSame(['Lait'], $ingredient->getManualAllergens());
        self::assertSame('error', $result['type']);
    }
}
