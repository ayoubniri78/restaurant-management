<?php

namespace App\Tests\Unit;

use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;
use App\Service\OrderWorkflow;
use PHPUnit\Framework\TestCase;

class OrderWorkflowTest extends TestCase
{
    private OrderWorkflow $orderWorkflow;

    protected function setUp(): void
    {
        $this->orderWorkflow = new OrderWorkflow();
    }

    public function testOrderLifecycleTransitionsAreValid(): void
    {
        self::assertTrue($this->orderWorkflow->isValidOrderTransition(OrderStatus::DRAFT, OrderStatus::CONFIRMED));
        self::assertTrue($this->orderWorkflow->isValidOrderTransition(OrderStatus::CONFIRMED, OrderStatus::IN_PREPARATION));
        self::assertTrue($this->orderWorkflow->isValidOrderTransition(OrderStatus::IN_PREPARATION, OrderStatus::READY));
        self::assertTrue($this->orderWorkflow->isValidOrderTransition(OrderStatus::READY, OrderStatus::SERVED));
    }

    public function testOrderCanBeCancelledBeforeBeingServed(): void
    {
        self::assertTrue($this->orderWorkflow->isValidOrderTransition(OrderStatus::DRAFT, OrderStatus::CANCELLED));
        self::assertTrue($this->orderWorkflow->isValidOrderTransition(OrderStatus::CONFIRMED, OrderStatus::CANCELLED));
        self::assertTrue($this->orderWorkflow->isValidOrderTransition(OrderStatus::IN_PREPARATION, OrderStatus::CANCELLED));
        self::assertTrue($this->orderWorkflow->isValidOrderTransition(OrderStatus::READY, OrderStatus::CANCELLED));
    }

    public function testServedOrderCannotTransitionFurther(): void
    {
        self::assertFalse($this->orderWorkflow->isValidOrderTransition(OrderStatus::SERVED, OrderStatus::CANCELLED));
        self::assertFalse($this->orderWorkflow->isValidOrderTransition(OrderStatus::SERVED, OrderStatus::IN_PREPARATION));
        self::assertFalse($this->orderWorkflow->isValidOrderTransition(OrderStatus::CANCELLED, OrderStatus::CONFIRMED));
    }

    public function testOrderCannotSkipLifecycleSteps(): void
    {
        self::assertFalse($this->orderWorkflow->isValidOrderTransition(OrderStatus::DRAFT, OrderStatus::SERVED));
        self::assertFalse($this->orderWorkflow->isValidOrderTransition(OrderStatus::CONFIRMED, OrderStatus::READY));
        self::assertFalse($this->orderWorkflow->isValidOrderTransition(OrderStatus::IN_PREPARATION, OrderStatus::SERVED));
    }

    public function testItemLifecycleTransitionsAreValid(): void
    {
        self::assertTrue($this->orderWorkflow->isValidItemTransition(OrderItemStatus::PENDING, OrderItemStatus::IN_PREPARATION));
        self::assertTrue($this->orderWorkflow->isValidItemTransition(OrderItemStatus::IN_PREPARATION, OrderItemStatus::READY));
        self::assertTrue($this->orderWorkflow->isValidItemTransition(OrderItemStatus::READY, OrderItemStatus::SERVED));
    }

    public function testServedItemCannotTransitionFurther(): void
    {
        self::assertFalse($this->orderWorkflow->isValidItemTransition(OrderItemStatus::SERVED, OrderItemStatus::CANCELLED));
        self::assertFalse($this->orderWorkflow->isValidItemTransition(OrderItemStatus::SERVED, OrderItemStatus::IN_PREPARATION));
    }

    public function testOrderCanBeCancelledOnlyBeforeServed(): void
    {
        self::assertTrue($this->orderWorkflow->canCancelOrder(OrderStatus::DRAFT));
        self::assertTrue($this->orderWorkflow->canCancelOrder(OrderStatus::CONFIRMED));
        self::assertTrue($this->orderWorkflow->canCancelOrder(OrderStatus::IN_PREPARATION));
        self::assertTrue($this->orderWorkflow->canCancelOrder(OrderStatus::READY));

        self::assertFalse($this->orderWorkflow->canCancelOrder(OrderStatus::SERVED));
        self::assertFalse($this->orderWorkflow->canCancelOrder(OrderStatus::CANCELLED));
        self::assertFalse($this->orderWorkflow->canCancelOrder(null));
    }

    public function testItemCanBeCancelledOnlyBeforeServed(): void
    {
        self::assertTrue($this->orderWorkflow->canCancelItem(OrderItemStatus::PENDING));
        self::assertTrue($this->orderWorkflow->canCancelItem(OrderItemStatus::IN_PREPARATION));
        self::assertTrue($this->orderWorkflow->canCancelItem(OrderItemStatus::READY));

        self::assertFalse($this->orderWorkflow->canCancelItem(OrderItemStatus::SERVED));
        self::assertFalse($this->orderWorkflow->canCancelItem(OrderItemStatus::CANCELLED));
        self::assertFalse($this->orderWorkflow->canCancelItem(null));
    }

    public function testOnlyDraftConfirmedInPreparationReadyAreActiveOrdersForATable(): void
    {
        self::assertTrue($this->orderWorkflow->isActiveStatus(OrderStatus::DRAFT));
        self::assertTrue($this->orderWorkflow->isActiveStatus(OrderStatus::CONFIRMED));
        self::assertTrue($this->orderWorkflow->isActiveStatus(OrderStatus::IN_PREPARATION));
        self::assertTrue($this->orderWorkflow->isActiveStatus(OrderStatus::READY));

        self::assertFalse($this->orderWorkflow->isActiveStatus(OrderStatus::SERVED));
        self::assertFalse($this->orderWorkflow->isActiveStatus(OrderStatus::CANCELLED));
    }

    public function testDerivedOrderStatusIsDraftWithoutItems(): void
    {
        self::assertSame(OrderStatus::DRAFT, $this->orderWorkflow->deriveOrderStatusFromItems([]));
    }

    public function testDerivedOrderStatusIsCancelledWhenAllItemsCancelled(): void
    {
        self::assertSame(
            OrderStatus::CANCELLED,
            $this->orderWorkflow->deriveOrderStatusFromItems([
                OrderItemStatus::CANCELLED,
                OrderItemStatus::CANCELLED,
            ]),
        );
    }

    public function testDerivedOrderStatusIsServedWhenAllItemsServed(): void
    {
        self::assertSame(
            OrderStatus::SERVED,
            $this->orderWorkflow->deriveOrderStatusFromItems([
                OrderItemStatus::SERVED,
                OrderItemStatus::SERVED,
            ]),
        );
    }

    public function testDerivedOrderStatusIsReadyWhenAllItemsReady(): void
    {
        self::assertSame(
            OrderStatus::READY,
            $this->orderWorkflow->deriveOrderStatusFromItems([
                OrderItemStatus::READY,
                OrderItemStatus::READY,
            ]),
        );
    }

    public function testDerivedOrderStatusIsInPreparationWhenAnItemStarted(): void
    {
        self::assertSame(
            OrderStatus::IN_PREPARATION,
            $this->orderWorkflow->deriveOrderStatusFromItems([
                OrderItemStatus::PENDING,
                OrderItemStatus::IN_PREPARATION,
            ]),
        );
    }

    public function testDerivedOrderStatusIsConfirmedWhenItemsArePending(): void
    {
        self::assertSame(
            OrderStatus::CONFIRMED,
            $this->orderWorkflow->deriveOrderStatusFromItems([
                OrderItemStatus::PENDING,
                OrderItemStatus::PENDING,
            ]),
        );
    }
}
