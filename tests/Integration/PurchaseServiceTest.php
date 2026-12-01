<?php

namespace App\Tests\Integration;

use App\Entity\Ingredient;
use App\Enum\PurchaseStatus;
use App\Enum\StockMovementType;
use App\Enum\UnitOfMeasure;
use App\Repository\StockMovementRepository;
use App\Repository\SupplierRepository;
use App\Repository\UserRepository;
use App\Service\PurchaseService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class PurchaseServiceTest extends KernelTestCase
{
    private PurchaseService $purchaseService;
    private SupplierRepository $supplierRepository;
    private StockMovementRepository $stockMovementRepository;
    private UserRepository $userRepository;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->purchaseService = static::getContainer()->get(PurchaseService::class);
        $this->supplierRepository = static::getContainer()->get(SupplierRepository::class);
        $this->stockMovementRepository = static::getContainer()->get(StockMovementRepository::class);
        $this->userRepository = static::getContainer()->get(UserRepository::class);
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
    }

    public function testReceivePurchaseCreatesMovementIncreasesStockAndUpdatesAverageCost(): void
    {
        $supplier = $this->supplierRepository->findOneBy(['name' => 'Metro Maroc']);
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($supplier);
        self::assertNotNull($user);

        // Isolated ingredient so the shared test database is not polluted.
        $ingredient = (new Ingredient())
            ->setName('__m3c_purchase_test__')
            ->setBaseUnit(UnitOfMeasure::G)
            ->setCurrentStock('5000.0000')
            ->setMinStock('0.0000')
            ->setAvgUnitCost('0.0100')
            ->setActive(true);
        $this->entityManager->persist($ingredient);
        $this->entityManager->flush();

        $purchase = $this->purchaseService->createPurchase($supplier, [
            ['ingredient' => $ingredient, 'quantity' => '5000', 'unit' => UnitOfMeasure::G, 'unitPrice' => '0.0200'],
        ], $user);
        self::assertSame(PurchaseStatus::ORDERED, $purchase->getStatus());

        // PRD BR-13: stock increases only when received.
        self::assertSame('5000.0000', $ingredient->getCurrentStock());

        $this->purchaseService->receivePurchase($purchase, $user);

        self::assertSame(PurchaseStatus::RECEIVED, $purchase->getStatus());
        self::assertNotNull($purchase->getReceivedAt());
        self::assertSame('10000.0000', $ingredient->getCurrentStock());

        // PRD CMUP: (stock * cost + qty * price) / (stock + qty) = (5000*0.01 + 5000*0.02) / 10000 = 0.0150
        self::assertSame('0.0150', $ingredient->getAvgUnitCost());

        // BR-09 + PRD: PURCHASE movement, signed +, base unit, linked to purchase item.
        $movements = $this->stockMovementRepository->findBy(['ingredient' => $ingredient]);
        self::assertCount(1, $movements);
        self::assertSame(StockMovementType::PURCHASE, $movements[0]->getType());
        self::assertSame('5000.0000', $movements[0]->getQuantity());
        self::assertSame(UnitOfMeasure::G, $movements[0]->getUnit());
        self::assertNotNull($movements[0]->getPurchaseItem());
    }

    public function testReceivePurchaseRefusesWhenAlreadyReceived(): void
    {
        $supplier = $this->supplierRepository->findOneBy(['name' => 'Metro Maroc']);
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($supplier);
        self::assertNotNull($user);

        $ingredient = (new Ingredient())
            ->setName('__m3c_purchase_replay_test__')
            ->setBaseUnit(UnitOfMeasure::G)
            ->setCurrentStock('0.0000')
            ->setMinStock('0.0000')
            ->setAvgUnitCost('0.0000')
            ->setActive(true);
        $this->entityManager->persist($ingredient);
        $this->entityManager->flush();

        $purchase = $this->purchaseService->createPurchase($supplier, [
            ['ingredient' => $ingredient, 'quantity' => '1', 'unit' => UnitOfMeasure::G, 'unitPrice' => '1.0000'],
        ], $user);

        $this->purchaseService->receivePurchase($purchase, $user);

        // BR-21: a received purchase is immutable; replay must be refused.
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('BR-21');
        $this->purchaseService->receivePurchase($purchase, $user);
    }
}
