<?php

namespace App\Service;

use App\Entity\CustomerOrder;
use App\Entity\Dish;
use App\Entity\Ingredient;
use App\Entity\Menu;
use App\Entity\OrderItem;
use App\Entity\DiningTable;
use App\Entity\User;
use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;
use App\Repository\CustomerOrderRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class OrderService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CustomerOrderRepository $orderRepository,
        private readonly OrderWorkflow $orderWorkflow,
        private readonly AvailabilityService $availabilityService,
        private readonly RecipeExpander $recipeExpander,
        private readonly StockService $stockService,
        private readonly UnitConverter $unitConverter,
    ) {
    }

    /**
     * BR-16: a table can have at most one active order at a time.
     */
    public function createDraftOrder(DiningTable $diningTable, User $waiter): CustomerOrder
    {
        $orders = $this->orderRepository->findBy(['diningTable' => $diningTable]);
        foreach ($orders as $existing) {
            if ($this->orderWorkflow->isActiveStatus($existing->getStatus())) {
                throw new \RuntimeException('Table already has an active order (BR-16).');
            }
        }

        $order = new CustomerOrder();
        $order->setDiningTable($diningTable);
        $order->setWaiter($waiter);
        $this->entityManager->persist($order);
        $this->entityManager->flush();

        return $order;
    }

    public function addDishItemToOrder(CustomerOrder $order, Dish $dish, int $quantity): OrderItem
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Order item quantity must be strictly positive (BR-02).');
        }

        $item = new OrderItem();
        $item->setOrder($order);
        $item->setDish($dish);
        $item->setQuantity($quantity);
        $item->setStatus(OrderItemStatus::PENDING);
        $order->addItem($item);
        $this->entityManager->persist($item);

        return $item;
    }

    /**
     * BR-14: menu choices must respect the menu's allowed options.
     * A menu order creates a parent order item (menu price) plus child dish items (price 0).
     */
    public function addMenuToOrder(CustomerOrder $order, Menu $menu, array $dishes): OrderItem
    {
        if ($dishes === []) {
            throw new \InvalidArgumentException('Menu order must contain at least one dish.');
        }

        foreach ($dishes as $dish) {
            if (!$this->isDishAllowedInMenu($menu, $dish)) {
                throw new \InvalidArgumentException('Dish is not allowed in the menu section (BR-14).');
            }
        }

        $parent = new OrderItem();
        $parent->setOrder($order);
        $parent->setMenu($menu);
        $parent->setQuantity(count($dishes));
        $parent->setStatus(OrderItemStatus::PENDING);
        $parent->setPriceSnapshot($menu->getPrice());
        $order->addItem($parent);

        foreach ($dishes as $dish) {
            $child = new OrderItem();
            $child->setOrder($order);
            $child->setParentItem($parent);
            $parent->getChildItems()->add($child);
            $child->setDish($dish);
            $child->setQuantity(1);
            $child->setStatus(OrderItemStatus::PENDING);
            $child->setPriceSnapshot('0.0000');
            $order->addItem($child);
            $this->entityManager->persist($child);
        }

        $this->entityManager->persist($parent);

        return $parent;
    }

    /**
     * BR-17/BR-22/BR-12: confirming re-checks availability (hard check) and freezes the price snapshot.
     */
    public function confirmOrder(CustomerOrder $order): void
    {
        if (!($this->orderWorkflow->isValidOrderTransition($order->getStatus(), OrderStatus::CONFIRMED))) {
            throw new \RuntimeException('Order cannot be confirmed from status ' . $order->getStatus()->value . ' (BR-22).');
        }

        $this->entityManager->beginTransaction();
        try {
            $this->assertAffordable($order);

            foreach ($order->getItems() as $item) {
                if ($item->getStatus() === OrderItemStatus::CANCELLED) {
                    continue;
                }
                if ($item->getDish() !== null) {
                    $item->setPriceSnapshot($item->getDish()->getPrice());
                } elseif ($item->getMenu() !== null) {
                    $item->setPriceSnapshot($item->getMenu()->getPrice());
                }
            }

            $order->setStatus(OrderStatus::CONFIRMED);
            $order->setConfirmedAt(new \DateTimeImmutable());
            $this->entityManager->flush();
            $this->entityManager->commit();
        } catch (\Throwable $e) {
            $this->entityManager->rollback();
            throw $e;
        }
    }

    /**
     * BR-05/BR-06/BR-18: serve an order item, consume stock once, snapshot the cost, mark it served.
     */
    public function serveItem(OrderItem $orderItem, User $user): void
    {
        if ($orderItem->getConsumedAt() !== null) {
            throw new \RuntimeException('Order item already consumed stock (BR-06).');
        }
        if (!($this->orderWorkflow->isValidItemTransition($orderItem->getStatus(), OrderItemStatus::SERVED))) {
            throw new \RuntimeException('Order item cannot be served from status ' . $orderItem->getStatus()->value . ' (BR-22).');
        }
        if ($orderItem->getDish() === null) {
            throw new \RuntimeException('Order item must reference a dish to be served (BR-14).');
        }

        $dish = $orderItem->getDish();

        // BR-05/BR-06 + PRD integrity: serve in ONE transaction (order item lock + stock + consumedAt + order status).
        $this->entityManager->beginTransaction();
        try {
            $this->entityManager->lock($orderItem, LockMode::PESSIMISTIC_WRITE);

            // Re-check inside the lock: an item never consumes stock more than once (BR-06).
            if ($orderItem->getConsumedAt() !== null) {
                throw new \RuntimeException('Order item already consumed stock (BR-06).');
            }

            $requirements = [];
            foreach ($this->recipeExpander->expandDish($dish, (string) $orderItem->getQuantity()) as $requirement) {
                $requirements[] = ['ingredient' => $requirement['ingredient'], 'quantity' => $requirement['quantity']];
            }

            $movements = $this->stockService->consumeForOrder($orderItem, $requirements, $user);

            $cost = '0';
            foreach ($movements as $movement) {
                $consumedQuantity = $this->unitConverter->isNegative($movement->getQuantity())
                    ? substr($movement->getQuantity(), 1)
                    : $movement->getQuantity();
                $cost = bcadd($cost, bcmul($this->unitConverter->normalizeDecimal($consumedQuantity), $this->unitConverter->normalizeDecimal($movement->getUnitCost() ?? '0'), 8), 8);
            }
            $orderItem->setCostSnapshot($this->unitConverter->formatDecimal($cost, 4));
            $orderItem->setConsumedAt(new \DateTimeImmutable());
            $orderItem->setServedAt(new \DateTimeImmutable());
            $orderItem->setStatus(OrderItemStatus::SERVED);

            $this->recomputeOrderStatus($orderItem->getOrder());
            $this->entityManager->flush();
            $this->entityManager->commit();
        } catch (\Throwable $e) {
            $this->entityManager->rollback();
            throw $e;
        }
    }

    /**
     * BR-22 + BR-07: cancel an order only before it is SERVED; cancelled items never consume stock.
     * Single transaction; non-served, non-cancelled items are cancelled; served items cannot be cancelled.
     */
    public function cancelOrder(CustomerOrder $order): void
    {
        if (!$this->orderWorkflow->canCancelOrder($order->getStatus())) {
            throw new \RuntimeException('Order cannot be cancelled once served/cancelled (BR-22).');
        }

        $this->entityManager->beginTransaction();
        try {
            // A served item means the order cannot be cancelled; check before mutating (BR-22).
            foreach ($order->getItems() as $item) {
                if ($item->getStatus() === OrderItemStatus::SERVED) {
                    throw new \RuntimeException('Cannot cancel an order containing a served item (BR-22).');
                }
            }
            foreach ($order->getItems() as $item) {
                if ($this->orderWorkflow->canCancelItem($item->getStatus())) {
                    $item->setStatus(OrderItemStatus::CANCELLED);
                }
            }
            $order->setStatus(OrderStatus::CANCELLED);
            $this->entityManager->flush();
            $this->entityManager->commit();
        } catch (\Throwable $e) {
            $this->entityManager->rollback();
            throw $e;
        }
    }

    /**
     * BR-22 + BR-07: cancel a single item only before it is SERVED; cancelled items never consume stock.
     */
    public function cancelItem(OrderItem $item): void
    {
        if (!$this->orderWorkflow->canCancelItem($item->getStatus())) {
            throw new \RuntimeException('Order item cannot be cancelled once served/cancelled (BR-22).');
        }

        $this->entityManager->beginTransaction();
        try {
            $item->setStatus(OrderItemStatus::CANCELLED);
            // Cancel children of a cancelled menu parent.
            foreach ($item->getChildItems() as $child) {
                if ($this->orderWorkflow->canCancelItem($child->getStatus())) {
                    $child->setStatus(OrderItemStatus::CANCELLED);
                }
            }
            $this->recomputeOrderStatus($item->getOrder());
            $this->entityManager->flush();
            $this->entityManager->commit();
        } catch (\Throwable $e) {
            $this->entityManager->rollback();
            throw $e;
        }
    }

    /**
     * Kitchen status (PRD section 3, BR-22): PENDING > IN_PREPARATION > READY; kitchen cannot serve.
     * Only valid transitions are allowed; order status is re-derived from items.
     */
    public function updateItemKitchenStatus(OrderItem $item, OrderItemStatus $to): void
    {
        if ($item->getStatus() === OrderItemStatus::CANCELLED) {
            throw new \RuntimeException('Cannot change kitchen status of a cancelled item (BR-22).');
        }
        if ($to !== OrderItemStatus::IN_PREPARATION && $to !== OrderItemStatus::READY) {
            throw new \RuntimeException('Kitchen can only set IN_PREPARATION or READY (BR-22).');
        }
        if (!($this->orderWorkflow->isValidItemTransition($item->getStatus(), $to))) {
            throw new \RuntimeException('Invalid kitchen transition from ' . $item->getStatus()->value . ' (BR-22).');
        }

        $item->setStatus($to);
        $this->recomputeOrderStatus($item->getOrder());
        $this->entityManager->flush();
    }

    /**
     * BR-22: derive order status from dish-bearing items (menu parents are not kitchen work).
     */
    private function recomputeOrderStatus(?CustomerOrder $order): void
    {
        if ($order === null || $order->getStatus() === OrderStatus::CANCELLED) {
            return;
        }

        $statuses = [];
        foreach ($order->getItems() as $item) {
            if ($item->getDish() === null) {
                continue;
            }
            $statuses[] = $item->getStatus();
        }

        if ($statuses !== []) {
            $order->setStatus($this->orderWorkflow->deriveOrderStatusFromItems($statuses));
        }
    }

    private function isDishAllowedInMenu(Menu $menu, Dish $dish): bool
    {
        foreach ($menu->getSections() as $section) {
            foreach ($section->getOptions() as $option) {
                if ($option->getDish()?->getId() === $dish->getId()) {
                    return true;
                }
            }
        }

        return false;
    }

    private function assertAffordable(CustomerOrder $order): void
    {
        foreach ($this->collectIngredients($order) as $ingredient) {
            $this->entityManager->lock($ingredient, LockMode::PESSIMISTIC_WRITE);
        }

        $committed = $this->committedQuantitiesFromOpenOrders($order);

        foreach ($order->getItems() as $item) {
            if ($item->getStatus() === OrderItemStatus::CANCELLED || $item->getDish() === null) {
                continue;
            }
            if (!$this->availabilityService->isDishAvailable($item->getDish(), $committed)) {
                throw new \RuntimeException('Order cannot be confirmed: some dishes are unavailable (BR-17).');
            }
        }
    }

    /**
     * @return Ingredient[]
     */
    private function collectIngredients(CustomerOrder $order): array
    {
        $ingredients = [];
        foreach ($order->getItems() as $item) {
            if ($item->getStatus() === OrderItemStatus::CANCELLED || $item->getDish() === null) {
                continue;
            }
            foreach ($this->recipeExpander->expandDish($item->getDish()) as $requirement) {
                $ingredient = $requirement['ingredient'];
                $ingredients[$ingredient->getId() ?? spl_object_id($ingredient)] = $ingredient;
            }
        }

        return array_values($ingredients);
    }

    /**
     * @return array<string, string> ingredient name => committed quantity (base unit)
     */
    private function committedQuantitiesFromOpenOrders(CustomerOrder $order): array
    {
        $committed = [];

        foreach ($this->findOpenOrders($order) as $openOrder) {
            foreach ($openOrder->getItems() as $item) {
                if ($item->getStatus() === OrderItemStatus::CANCELLED || $item->getDish() === null) {
                    continue;
                }
                foreach ($this->recipeExpander->expandDish($item->getDish()) as $requirement) {
                    $name = $requirement['ingredient']->getName() ?? '';
                    $committed[$name] = bcadd($committed[$name] ?? '0', $requirement['quantity'], 8);
                }
            }
        }

        return $committed;
    }

    /**
     * @return CustomerOrder[]
     */
    private function findOpenOrders(CustomerOrder $order): array
    {
        $openOrders = [];

        foreach ([OrderStatus::DRAFT, OrderStatus::CONFIRMED, OrderStatus::IN_PREPARATION, OrderStatus::READY] as $status) {
            foreach ($this->orderRepository->findBy(['status' => $status]) as $candidate) {
                if ($candidate->getId() === $order->getId()) {
                    continue;
                }
                if ($this->orderWorkflow->isActiveStatus($candidate->getStatus())) {
                    $openOrders[] = $candidate;
                }
            }
        }

        return $openOrders;
    }
}
