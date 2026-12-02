<?php

namespace App\Tests\Integration;

use App\Entity\OrderItem;
use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;
use App\Repository\DiningTableRepository;
use App\Repository\DishRepository;
use App\Repository\UserRepository;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class OrderServiceKitchenTest extends KernelTestCase
{
    private OrderService $orderService;
    private DiningTableRepository $diningTableRepository;
    private DishRepository $dishRepository;
    private UserRepository $userRepository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->orderService = static::getContainer()->get(OrderService::class);
        $this->diningTableRepository = static::getContainer()->get(DiningTableRepository::class);
        $this->dishRepository = static::getContainer()->get(DishRepository::class);
        $this->userRepository = static::getContainer()->get(UserRepository::class);
    }

    private function confirmedItem(int $tableNumber): OrderItem
    {
        $table = $this->diningTableRepository->findOneBy(['number' => $tableNumber]);
        $waiter = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        $dish = $this->dishRepository->findOneBy(['name' => 'Tiramisu']);
        self::assertNotNull($table);
        self::assertNotNull($waiter);
        self::assertNotNull($dish);

        $order = $this->orderService->createDraftOrder($table, $waiter);
        $item = $this->orderService->addDishItemToOrder($order, $dish, 1);
        $this->orderService->confirmOrder($order);

        return $item;
    }

    public function testKitchenProgressionPendingToInPreparationToReadyAndOrderDerivation(): void
    {
        $item = $this->confirmedItem(11);
        self::assertSame(OrderItemStatus::PENDING, $item->getStatus());
        self::assertSame(OrderStatus::CONFIRMED, $item->getOrder()->getStatus());

        $this->orderService->updateItemKitchenStatus($item, OrderItemStatus::IN_PREPARATION);
        self::assertSame(OrderItemStatus::IN_PREPARATION, $item->getStatus());
        self::assertSame(OrderStatus::IN_PREPARATION, $item->getOrder()->getStatus());

        $this->orderService->updateItemKitchenStatus($item, OrderItemStatus::READY);
        self::assertSame(OrderItemStatus::READY, $item->getStatus());
        self::assertSame(OrderStatus::READY, $item->getOrder()->getStatus());
    }

    public function testKitchenCannotServeOrCancelOrSkip(): void
    {
        $item = $this->confirmedItem(12);

        // Kitchen cannot set SERVED (waiter serves) nor CANCELLED here, nor skip to READY from PENDING.
        foreach ([OrderItemStatus::SERVED, OrderItemStatus::CANCELLED, OrderItemStatus::READY] as $invalid) {
            try {
                $this->orderService->updateItemKitchenStatus($item, $invalid);
                self::fail('Expected RuntimeException for invalid kitchen transition to ' . $invalid->value);
            } catch (\RuntimeException $e) {
                self::assertStringContainsString('BR-22', $e->getMessage());
            }
        }
        self::assertSame(OrderItemStatus::PENDING, $item->getStatus());
    }
}
