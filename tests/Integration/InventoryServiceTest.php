<?php

namespace App\Tests\Integration;

use App\Entity\Ingredient;
use App\Enum\InventoryStatus;
use App\Enum\StockMovementType;
use App\Enum\UnitOfMeasure;
use App\Repository\StockMovementRepository;
use App\Repository\UserRepository;
use App\Service\InventoryService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class InventoryServiceTest extends KernelTestCase
{
    private InventoryService $inventoryService;
    private StockMovementRepository $stockMovementRepository;
    private UserRepository $userRepository;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->inventoryService = static::getContainer()->get(InventoryService::class);
        $this->stockMovementRepository = static::getContainer()->get(StockMovementRepository::class);
        $this->userRepository = static::getContainer()->get(UserRepository::class);
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
    }

    public function testValidateInventoryCreatesAdjustmentForNonZeroVarianceAndIsImmutable(): void
    {
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($user);

        $ingredient = (new Ingredient())
            ->setName('__m3c_inventory_test__')
            ->setBaseUnit(UnitOfMeasure::G)
            ->setCurrentStock('1000.0000')
            ->setMinStock('0.0000')
            ->setAvgUnitCost('0.0100')
            ->setActive(true);
        $this->entityManager->persist($ingredient);
        $this->entityManager->flush();

        $inventory = $this->inventoryService->openInventory($user);
        self::assertSame(InventoryStatus::OPEN, $inventory->getStatus());

        // Find our ingredient's line; theoretical snapshot == current stock at open.
        $target = null;
        foreach ($inventory->getItems() as $item) {
            if ($item->getIngredient() === $ingredient) {
                $target = $item;
                break;
            }
        }
        self::assertNotNull($target);
        self::assertSame('1000.0000', $target->getTheoreticalQty());

        // Physical count finds 900g -> variance -100.
        $this->inventoryService->setCountedQty($target, '900.0000');
        $this->inventoryService->validateInventory($inventory, $user);

        self::assertSame(InventoryStatus::VALIDATED, $inventory->getStatus());
        self::assertNotNull($inventory->getValidatedAt());
        self::assertSame('-100.0000', $target->getVariance());
        self::assertSame('900.0000', $ingredient->getCurrentStock());

        // BR-09/BR-10: traceable ADJUSTMENT movement, signed, linked to inventory item.
        $movements = array_values(array_filter(
            $this->stockMovementRepository->findBy(['ingredient' => $ingredient]),
            static fn ($m) => $m->getType() === StockMovementType::ADJUSTMENT,
        ));
        self::assertCount(1, $movements);
        self::assertSame('-100.0000', $movements[0]->getQuantity());
        self::assertNotNull($movements[0]->getInventoryItem());

        // BR-21: a validated inventory is immutable.
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('BR-21');
        $this->inventoryService->validateInventory($inventory, $user);
    }

    public function testValidateInventorySkipsUncountedAndZeroVarianceLines(): void
    {
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($user);

        $ingredient = (new Ingredient())
            ->setName('__m3c_inventory_nochange__')
            ->setBaseUnit(UnitOfMeasure::G)
            ->setCurrentStock('500.0000')
            ->setMinStock('0.0000')
            ->setAvgUnitCost('0.0100')
            ->setActive(true);
        $this->entityManager->persist($ingredient);
        $this->entityManager->flush();

        $inventory = $this->inventoryService->openInventory($user);

        $target = null;
        foreach ($inventory->getItems() as $item) {
            if ($item->getIngredient() === $ingredient) {
                $target = $item;
                break;
            }
        }
        self::assertNotNull($target);

        // Counted == theoretical -> no adjustment for this ingredient.
        $this->inventoryService->setCountedQty($target, '500.0000');
        $this->inventoryService->validateInventory($inventory, $user);

        $adjustments = array_filter(
            $this->stockMovementRepository->findBy(['ingredient' => $ingredient]),
            static fn ($m) => $m->getType() === StockMovementType::ADJUSTMENT,
        );
        self::assertCount(0, $adjustments);
        self::assertSame('500.0000', $ingredient->getCurrentStock());
        self::assertSame('0.0000', $target->getVariance());
    }
}
