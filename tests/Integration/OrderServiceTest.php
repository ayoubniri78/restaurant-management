<?php

namespace App\Tests\Integration;

use App\Entity\CustomerOrder;
use App\Entity\Dish;
use App\Entity\OrderItem;
use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;
use App\Repository\CustomerOrderRepository;
use App\Repository\DishRepository;
use App\Repository\DiningTableRepository;
use App\Repository\IngredientRepository;
use App\Repository\MenuRepository;
use App\Repository\UserRepository;
use App\Service\OrderService;
use App\Service\StockService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class OrderServiceTest extends KernelTestCase
{
    private OrderService $orderService;
    private StockService $stockService;
    private CustomerOrderRepository $orderRepository;
    private DiningTableRepository $diningTableRepository;
    private UserRepository $userRepository;
    private DishRepository $dishRepository;
    private MenuRepository $menuRepository;
    private IngredientRepository $ingredientRepository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->orderService = static::getContainer()->get(OrderService::class);
        $this->stockService = static::getContainer()->get(StockService::class);
        $this->orderRepository = static::getContainer()->get(CustomerOrderRepository::class);
        $this->diningTableRepository = static::getContainer()->get(DiningTableRepository::class);
        $this->userRepository = static::getContainer()->get(UserRepository::class);
        $this->dishRepository = static::getContainer()->get(DishRepository::class);
        $this->menuRepository = static::getContainer()->get(MenuRepository::class);
        $this->ingredientRepository = static::getContainer()->get(IngredientRepository::class);
    }

    public function testCreateDraftOrderStartsDraftOrderForTable(): void
    {
        $table = $this->diningTableRepository->findOneBy(['number' => 1]);
        $waiter = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($table);
        self::assertNotNull($waiter);

        $order = $this->orderService->createDraftOrder($table, $waiter);

        self::assertInstanceOf(CustomerOrder::class, $order);
        self::assertSame(OrderStatus::DRAFT, $order->getStatus());
        self::assertSame($table, $order->getDiningTable());
        self::assertSame($waiter, $order->getWaiter());
    }

    public function testCreateDraftOrderRefusesSecondActiveOrderForSameTable(): void
    {
        $table = $this->diningTableRepository->findOneBy(['number' => 2]);
        $waiter = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($table);
        self::assertNotNull($waiter);

        $this->orderService->createDraftOrder($table, $waiter);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('BR-16');
        $this->orderService->createDraftOrder($table, $waiter);
    }

    public function testConfirmOrderFreezesPriceSnapshotAndMovesToConfirmed(): void
    {
        $table = $this->diningTableRepository->findOneBy(['number' => 3]);
        $waiter = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        $dish = $this->dishRepository->findOneBy(['name' => 'Salade César']);
        self::assertNotNull($table);
        self::assertNotNull($waiter);
        self::assertNotNull($dish);

        $order = $this->orderService->createDraftOrder($table, $waiter);
        $item = $this->orderService->addDishItemToOrder($order, $dish, 2);
        $this->orderService->confirmOrder($order);

        self::assertSame(OrderStatus::CONFIRMED, $order->getStatus());
        self::assertNotNull($order->getConfirmedAt());
        self::assertCount(1, $order->getItems());
        self::assertSame('45', $item->getPriceSnapshot());
    }

    public function testConfirmOrderRefusesUnavailableItem(): void
    {
        $table = $this->diningTableRepository->findOneBy(['number' => 4]);
        $waiter = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        $dish = $this->dishRepository->findOneBy(['name' => 'Salade César']);
        $poulet = $this->ingredientRepository->findOneBy(['name' => 'Poulet']);
        self::assertNotNull($table);
        self::assertNotNull($waiter);
        self::assertNotNull($dish);
        self::assertNotNull($poulet);

        $order = $this->orderService->createDraftOrder($table, $waiter);
        $this->orderService->addDishItemToOrder($order, $dish, 1);

        // Consume most of the chicken stock so the dish becomes unavailable.
        $this->stockService->consume($poulet, '7950', $waiter);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('BR-17');
        $this->orderService->confirmOrder($order);
    }

    public function testAddMenuToOrderCreatesParentAndChildrenWithZeroSnapshot(): void
    {
        $table = $this->diningTableRepository->findOneBy(['number' => 5]);
        $waiter = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        $menu = $this->menuRepository->findOneBy(['name' => 'Menu Déjeuner']);
        $salade = $this->dishRepository->findOneBy(['name' => 'Salade César']);
        self::assertNotNull($table);
        self::assertNotNull($waiter);
        self::assertNotNull($menu);
        self::assertNotNull($salade);

        $order = $this->orderService->createDraftOrder($table, $waiter);
        $parent = $this->orderService->addMenuToOrder($order, $menu, [$salade]);

        self::assertInstanceOf(OrderItem::class, $parent);
        self::assertSame($menu, $parent->getMenu());
        self::assertSame('95', $parent->getPriceSnapshot());
        self::assertCount(1, $parent->getChildItems());
        $child = $parent->getChildItems()->first();
        self::assertSame($salade, $child->getDish());
        self::assertSame($parent, $child->getParentItem());
        self::assertSame(OrderItemStatus::PENDING, $child->getStatus());
        self::assertSame('0.0000', $child->getPriceSnapshot());
    }

    public function testAddMenuToOrderRefusesDishNotAllowedInMenu(): void
    {
        $table = $this->diningTableRepository->findOneBy(['number' => 6]);
        $waiter = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        $menu = $this->menuRepository->findOneBy(['name' => 'Menu Déjeuner']);
        $pizza = $this->dishRepository->findOneBy(['name' => 'Pizza margherita']);
        self::assertNotNull($table);
        self::assertNotNull($waiter);
        self::assertNotNull($menu);
        self::assertNotNull($pizza);

        $order = $this->orderService->createDraftOrder($table, $waiter);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('BR-14');
        $this->orderService->addMenuToOrder($order, $menu, [$pizza]);
    }

    public function testServeItemConsumesStockSnapshotsCostAndMarksServed(): void
    {
        $table = $this->diningTableRepository->findOneBy(['number' => 7]);
        $waiter = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        $dish = $this->dishRepository->findOneBy(['name' => 'Tiramisu']);
        $creme = $this->ingredientRepository->findOneBy(['name' => 'Crème']);
        self::assertNotNull($table);
        self::assertNotNull($waiter);
        self::assertNotNull($dish);
        self::assertNotNull($creme);

        $order = $this->orderService->createDraftOrder($table, $waiter);
        $item = $this->orderService->addDishItemToOrder($order, $dish, 1);
        $this->orderService->confirmOrder($order);
        $item->setStatus(OrderItemStatus::IN_PREPARATION);
        $item->setStatus(OrderItemStatus::READY);

        $this->orderService->serveItem($item, $waiter);

        self::assertSame(OrderItemStatus::SERVED, $item->getStatus());
        self::assertNotNull($item->getConsumedAt());
        self::assertNotNull($item->getServedAt());
        self::assertSame('1.9450', $item->getCostSnapshot());

        self::assertSame('3880.0000', $creme->getCurrentStock());
    }

    public function testServeItemTwiceIsRefused(): void
    {
        $table = $this->diningTableRepository->findOneBy(['number' => 8]);
        $waiter = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        $dish = $this->dishRepository->findOneBy(['name' => 'Tiramisu']);
        self::assertNotNull($table);
        self::assertNotNull($waiter);
        self::assertNotNull($dish);

        $order = $this->orderService->createDraftOrder($table, $waiter);
        $item = $this->orderService->addDishItemToOrder($order, $dish, 1);
        $this->orderService->confirmOrder($order);
        $item->setStatus(OrderItemStatus::IN_PREPARATION);
        $item->setStatus(OrderItemStatus::READY);
        $this->orderService->serveItem($item, $waiter);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('BR-06');
        $this->orderService->serveItem($item, $waiter);
    }

    public function testServeItemOfCancelledOrderItemIsRefused(): void
    {
        $table = $this->diningTableRepository->findOneBy(['number' => 9]);
        $waiter = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        $dish = $this->dishRepository->findOneBy(['name' => 'Tiramisu']);
        self::assertNotNull($table);
        self::assertNotNull($waiter);
        self::assertNotNull($dish);

        $order = $this->orderService->createDraftOrder($table, $waiter);
        $item = $this->orderService->addDishItemToOrder($order, $dish, 1);
        $this->orderService->confirmOrder($order);
        $item->setStatus(OrderItemStatus::CANCELLED);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('BR-22');
        $this->orderService->serveItem($item, $waiter);
    }
}
