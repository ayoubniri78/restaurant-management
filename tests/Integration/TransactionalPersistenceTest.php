<?php

namespace App\Tests\Integration;

use App\Entity\CustomerOrder;
use App\Entity\DiningTable;
use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\Inventory;
use App\Entity\Purchase;
use App\Entity\RecipeItem;
use App\Enum\InventoryStatus;
use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;
use App\Enum\PurchaseStatus;
use App\Enum\UnitOfMeasure;
use App\Repository\CustomerOrderRepository;
use App\Repository\InventoryRepository;
use App\Repository\PurchaseRepository;
use App\Repository\SupplierRepository;
use App\Repository\UserRepository;
use App\Service\InventoryService;
use App\Service\OrderService;
use App\Service\PurchaseService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Regression: changes must be flushed before commit and persisted across requests (clear + reload).
 */
class TransactionalPersistenceTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private UserRepository $userRepository;

    protected function setUp(): void
    {
        self::bootKernel();
        $c = static::getContainer();
        $this->em = $c->get(EntityManagerInterface::class);
        $this->userRepository = $c->get(UserRepository::class);
    }

    private function freshIngredient(string $name, string $stock): Ingredient
    {
        $ingredient = (new Ingredient())->setName($name)->setBaseUnit(UnitOfMeasure::G)
            ->setCurrentStock($stock)->setMinStock('0.0000')->setAvgUnitCost('0.0100')->setActive(true);
        $this->em->persist($ingredient);
        $this->em->flush();

        return $ingredient;
    }

    public function testConfirmOrderPersistsAcrossClearAndReload(): void
    {
        $c = static::getContainer();
        $orderService = $c->get(OrderService::class);
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($user);

        $ingredient = $this->freshIngredient('__txn_confirm__', '1000.0000');
        $dish = (new Dish())->setName('__txn_dish__')->setPrice('10.0000')->setActive(true);
        $this->em->persist($dish);
        $dish->addRecipeItem((new RecipeItem())->setIngredient($ingredient)->setQuantity('1.0000')->setUnit(UnitOfMeasure::G));
        $table = (new DiningTable())->setNumber(991)->setSeats(2)->setActive(true);
        $this->em->persist($table);
        $this->em->flush();

        $order = $orderService->createDraftOrder($table, $user);
        $orderService->addDishItemToOrder($order, $dish, 1);
        $orderService->confirmOrder($order);
        $id = $order->getId();

        $this->em->clear();
        $reloaded = $c->get(CustomerOrderRepository::class)->find($id);

        self::assertInstanceOf(CustomerOrder::class, $reloaded);
        self::assertSame(OrderStatus::CONFIRMED, $reloaded->getStatus());
        self::assertSame(1, $reloaded->getItems()->count());
        self::assertNotNull($reloaded->getConfirmedAt());
        $item = $reloaded->getItems()->first();
        self::assertNotNull($item);
        self::assertSame('10', $item->getPriceSnapshot());
    }

    public function testReceivePurchasePersistsAcrossClearAndReload(): void
    {
        $c = static::getContainer();
        $purchaseService = $c->get(PurchaseService::class);
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        $supplier = $c->get(SupplierRepository::class)->findOneBy(['name' => 'Metro Maroc']);
        self::assertNotNull($user);
        self::assertNotNull($supplier);

        $ingredient = $this->freshIngredient('__txn_purchase__', '0.0000');
        $purchase = $purchaseService->createPurchase($supplier, [
            ['ingredient' => $ingredient, 'quantity' => '1', 'unit' => UnitOfMeasure::G, 'unitPrice' => '1.0000'],
        ], $user);
        $purchaseService->receivePurchase($purchase, $user);
        $id = $purchase->getId();

        $this->em->clear();
        $reloaded = $c->get(PurchaseRepository::class)->find($id);

        self::assertInstanceOf(Purchase::class, $reloaded);
        self::assertSame(PurchaseStatus::RECEIVED, $reloaded->getStatus());
        self::assertNotNull($reloaded->getReceivedAt());
    }

    public function testValidateInventoryPersistsAcrossClearAndReload(): void
    {
        $c = static::getContainer();
        $inventoryService = $c->get(InventoryService::class);
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($user);

        $this->freshIngredient('__txn_inventory__', '100.0000');
        $inventory = $inventoryService->openInventory($user);
        $inventoryService->validateInventory($inventory, $user);
        $id = $inventory->getId();

        $this->em->clear();
        $reloaded = $c->get(InventoryRepository::class)->find($id);

        self::assertInstanceOf(Inventory::class, $reloaded);
        self::assertSame(InventoryStatus::VALIDATED, $reloaded->getStatus());
        self::assertNotNull($reloaded->getValidatedAt());
    }

    public function testServeItemPersistsStockAndOrderAcrossClearAndReload(): void
    {
        $c = static::getContainer();
        $orderService = $c->get(OrderService::class);
        $user = $this->userRepository->findOneBy(['email' => 'gerant@restaurant.test']);
        self::assertNotNull($user);

        $ingredient = $this->freshIngredient('__txn_serve__', '1000.0000');
        $dish = (new Dish())->setName('__txn_serve_dish__')->setPrice('10.0000')->setActive(true);
        $this->em->persist($dish);
        $dish->addRecipeItem((new RecipeItem())->setIngredient($ingredient)->setQuantity('5.0000')->setUnit(UnitOfMeasure::G));
        $table = (new DiningTable())->setNumber(992)->setSeats(2)->setActive(true);
        $this->em->persist($table);
        $this->em->flush();

        $order = $orderService->createDraftOrder($table, $user);
        $item = $orderService->addDishItemToOrder($order, $dish, 1);
        $orderService->confirmOrder($order);
        // kitchen progression to READY before serving
        $orderService->updateItemKitchenStatus($item, OrderItemStatus::IN_PREPARATION);
        $orderService->updateItemKitchenStatus($item, OrderItemStatus::READY);

        $orderService->serveItem($item, $user);
        $orderId = $order->getId();
        $itemId = $item->getId();

        $this->em->clear();

        $reloadedItem = $c->get(\App\Repository\OrderItemRepository::class)->find($itemId);
        $reloadedOrder = $c->get(CustomerOrderRepository::class)->find($orderId);
        $reloadedIngredient = $c->get(\App\Repository\IngredientRepository::class)->findOneBy(['name' => '__txn_serve__']);

        self::assertNotNull($reloadedItem);
        self::assertSame(OrderItemStatus::SERVED, $reloadedItem->getStatus());
        self::assertNotNull($reloadedItem->getConsumedAt());
        self::assertNotNull($reloadedItem->getServedAt());
        self::assertSame('0.05', $reloadedItem->getCostSnapshot()); // 5g @0.0100 = 0.05
        self::assertSame(OrderStatus::SERVED, $reloadedOrder->getStatus());
        self::assertSame('995', $reloadedIngredient->getCurrentStock()); // 1000 - 5
    }
}
