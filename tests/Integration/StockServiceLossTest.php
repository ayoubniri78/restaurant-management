<?php

namespace App\Tests\Integration;

use App\Entity\Ingredient;
use App\Enum\LossReason;
use App\Enum\StockMovementType;
use App\Enum\UnitOfMeasure;
use App\Repository\UserRepository;
use App\Service\StockService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class StockServiceLossTest extends KernelTestCase
{
    private StockService $stockService;
    private UserRepository $userRepository;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->stockService = static::getContainer()->get(StockService::class);
        $this->userRepository = static::getContainer()->get(UserRepository::class);
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
    }

    private function freshIngredient(string $name, string $stock): Ingredient
    {
        $ingredient = (new Ingredient())
            ->setName($name)
            ->setBaseUnit(UnitOfMeasure::G)
            ->setCurrentStock($stock)
            ->setMinStock('0.0000')
            ->setAvgUnitCost('0.0100')
            ->setActive(true);
        $this->entityManager->persist($ingredient);
        $this->entityManager->flush();

        return $ingredient;
    }

    public function testRecordLossCreatesLossMovementWithReasonUserAndOptionalComment(): void
    {
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($user);
        $ingredient = $this->freshIngredient('__m3c_loss_test__', '1000.0000');

        $movement = $this->stockService->recordLoss($ingredient, '100', LossReason::KITCHEN_ERROR, $user, 'burnt');

        // BR-19: mandatory reason + responsible user; BR-09 loss movement; stock decreased.
        self::assertSame(StockMovementType::LOSS, $movement->getType());
        self::assertSame(LossReason::KITCHEN_ERROR, $movement->getReason());
        self::assertSame($user, $movement->getUser());
        self::assertSame('burnt', $movement->getComment());
        self::assertSame('-100.0000', $movement->getQuantity());
        self::assertSame('900.0000', $ingredient->getCurrentStock());
    }

    public function testRecordLossSupportsAllReasons(): void
    {
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($user);

        foreach (LossReason::cases() as $reason) {
            $ingredient = $this->freshIngredient('__m3c_loss_reason__' . $reason->value, '500.0000');
            $movement = $this->stockService->recordLoss($ingredient, '10', $reason, $user);
            self::assertSame($reason, $movement->getReason());
            self::assertNull($movement->getComment()); // comment optional
        }
    }

    public function testRecordLossRejectsNonPositiveQuantity(): void
    {
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($user);
        $ingredient = $this->freshIngredient('__m3c_loss_zero__', '1000.0000');

        $this->expectException(\InvalidArgumentException::class);
        $this->stockService->recordLoss($ingredient, '0', LossReason::WASTE, $user);
    }

    public function testRecordLossCannotDriveStockNegative(): void
    {
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($user);
        $ingredient = $this->freshIngredient('__m3c_loss_neg__', '50.0000');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('BR-08');
        $this->stockService->recordLoss($ingredient, '100', LossReason::DAMAGED, $user);
    }
}
