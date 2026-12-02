<?php

namespace App\Tests\Integration;

use App\Entity\DiningTable;
use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\RecipeItem;
use App\Enum\UnitOfMeasure;
use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;
use App\Repository\DishRepository;
use App\Repository\UserRepository;
use App\Service\OrderService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class OrderServiceCancelTest extends KernelTestCase
{
    private OrderService $orderService;
    private EntityManagerInterface $em;
    private UserRepository $userRepository;
    private DishRepository $dishRepository;

    protected function setUp(): void
    {
        self::bootKernel();
        $c = static::getContainer();
        $this->orderService = $c->get(OrderService::class);
        $this->em = $c->get(EntityManagerInterface::class);
        $this->userRepository = $c->get(UserRepository::class);
        $this->dishRepository = $c->get(DishRepository::class);
    }

    private function confirmedOrder(int $tableNumber): array
    {
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($user);

        // Isolated dish + ingredient + table so no shared stock/order state is touched.
        $ingredient = (new Ingredient())->setName('__cancel_ing__' . $tableNumber)->setBaseUnit(UnitOfMeasure::G)
            ->setCurrentStock('1000.0000')->setMinStock('0.0000')->setAvgUnitCost('0.0100')->setActive(true);
        $this->em->persist($ingredient);
        $dish = (new Dish())->setName('__cancel_dish__' . $tableNumber)->setPrice('10.0000')->setActive(true);
        $this->em->persist($dish);
        $dish->addRecipeItem((new RecipeItem())->setIngredient($ingredient)->setQuantity('1.0000')->setUnit(UnitOfMeasure::G));
        $table = (new DiningTable())->setNumber($tableNumber)->setSeats(2)->setActive(true);
        $this->em->persist($table);
        $this->em->flush();

        $order = $this->orderService->createDraftOrder($table, $user);
        $item = $this->orderService->addDishItemToOrder($order, $dish, 1);
        $this->orderService->confirmOrder($order);

        return [$order, $item];
    }

    public function testCancelOrderBeforeServedCancelsItemsAndNeverConsumesStock(): void
    {
        [$order, $item] = $this->confirmedOrder(981);

        $this->orderService->cancelOrder($order);

        self::assertSame(OrderStatus::CANCELLED, $order->getStatus());
        self::assertSame(OrderItemStatus::CANCELLED, $item->getStatus());
        self::assertNull($item->getConsumedAt()); // BR-07
    }

    public function testCancelItemBeforeServed(): void
    {
        [$order, $item] = $this->confirmedOrder(982);

        $this->orderService->cancelItem($item);

        self::assertSame(OrderItemStatus::CANCELLED, $item->getStatus());
        self::assertNull($item->getConsumedAt());
        self::assertSame(OrderStatus::CANCELLED, $order->getStatus()); // all dish items cancelled
    }

    public function testCancelItemRefusesServed(): void
    {
        [$order, $item] = $this->confirmedOrder(983);
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($user);

        $this->orderService->updateItemKitchenStatus($item, OrderItemStatus::IN_PREPARATION);
        $this->orderService->updateItemKitchenStatus($item, OrderItemStatus::READY);
        $this->orderService->serveItem($item, $user);
        self::assertSame(OrderItemStatus::SERVED, $item->getStatus());

        // BR-22: cannot cancel a served item.
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('BR-22');
        $this->orderService->cancelItem($item);
    }

    public function testCancelOrderRefusesWhenServed(): void
    {
        [$order, $item] = $this->confirmedOrder(984);
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($user);

        $this->orderService->updateItemKitchenStatus($item, OrderItemStatus::IN_PREPARATION);
        $this->orderService->updateItemKitchenStatus($item, OrderItemStatus::READY);
        $this->orderService->serveItem($item, $user);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('BR-22');
        $this->orderService->cancelOrder($order);
    }
}
