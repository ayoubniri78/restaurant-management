<?php

namespace App\Tests\Integration;

use App\Entity\StockMovement;
use App\Entity\User;
use App\Enum\StockMovementType;
use App\Repository\IngredientRepository;
use App\Repository\UserRepository;
use App\Service\StockService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class StockServiceTest extends KernelTestCase
{
    private StockService $stockService;
    private IngredientRepository $ingredientRepository;
    private UserRepository $userRepository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->stockService = static::getContainer()->get(StockService::class);
        $this->ingredientRepository = static::getContainer()->get(IngredientRepository::class);
        $this->userRepository = static::getContainer()->get(UserRepository::class);
    }

    public function testConsumeCreatesMovementAndUpdatesCache(): void
    {
        $ingredient = $this->ingredientRepository->findOneBy(['name' => 'Farine']);
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($ingredient);
        self::assertNotNull($user);

        $movement = $this->stockService->consume($ingredient, '100', $user);

        self::assertSame(StockMovementType::CONSUMPTION, $movement->getType());
        self::assertSame('-100.0000', $movement->getQuantity());
        self::assertSame($user, $movement->getUser());
        self::assertSame('9900.0000', $ingredient->getCurrentStock());
    }

    public function testConsumeRefusesNegativeStock(): void
    {
        $ingredient = $this->ingredientRepository->findOneBy(['name' => 'Farine']);
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($ingredient);
        self::assertNotNull($user);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('BR-08');
        $this->stockService->consume($ingredient, '20000', $user);
    }
}
