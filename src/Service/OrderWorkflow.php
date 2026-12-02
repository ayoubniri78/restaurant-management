<?php

namespace App\Service;

use App\Enum\OrderItemStatus;
use App\Enum\OrderStatus;

class OrderWorkflow
{
    /**
     * Order lifecycle: DRAFT > CONFIRMED > IN_PREPARATION > READY > SERVED, plus CANCELLED.
     *
     * @var array<string, list<string>>
     */
    private const ORDER_TRANSITIONS = [
        OrderStatus::DRAFT->value => [OrderStatus::CONFIRMED->value, OrderStatus::CANCELLED->value],
        OrderStatus::CONFIRMED->value => [OrderStatus::IN_PREPARATION->value, OrderStatus::CANCELLED->value],
        OrderStatus::IN_PREPARATION->value => [OrderStatus::READY->value, OrderStatus::CANCELLED->value],
        OrderStatus::READY->value => [OrderStatus::SERVED->value, OrderStatus::CANCELLED->value],
        OrderStatus::SERVED->value => [],
        OrderStatus::CANCELLED->value => [],
    ];

    /**
     * Item lifecycle: PENDING > IN_PREPARATION > READY > SERVED, plus CANCELLED.
     *
     * @var array<string, list<string>>
     */
    private const ITEM_TRANSITIONS = [
        OrderItemStatus::PENDING->value => [OrderItemStatus::IN_PREPARATION->value, OrderItemStatus::CANCELLED->value],
        OrderItemStatus::IN_PREPARATION->value => [OrderItemStatus::READY->value, OrderItemStatus::CANCELLED->value],
        OrderItemStatus::READY->value => [OrderItemStatus::SERVED->value, OrderItemStatus::CANCELLED->value],
        OrderItemStatus::SERVED->value => [],
        OrderItemStatus::CANCELLED->value => [],
    ];

    /**
     * BR-22: only valid status transitions are allowed.
     */
    public function isValidOrderTransition(OrderStatus $from, OrderStatus $to): bool
    {
        $allowed = self::ORDER_TRANSITIONS[$from->value] ?? [];

        return in_array($to->value, $allowed, true);
    }

    /**
     * BR-22: only valid item status transitions are allowed.
     */
    public function isValidItemTransition(OrderItemStatus $from, OrderItemStatus $to): bool
    {
        $allowed = self::ITEM_TRANSITIONS[$from->value] ?? [];

        return in_array($to->value, $allowed, true);
    }

    /**
     * BR-22: an order can be cancelled only if it has not reached SERVED yet.
     */
    public function canCancelOrder(?OrderStatus $status): bool
    {
        return $status !== null
            && $status !== OrderStatus::SERVED
            && $status !== OrderStatus::CANCELLED;
    }

    /**
     * BR-22: an item can be cancelled only if it has not reached SERVED yet.
     */
    public function canCancelItem(?OrderItemStatus $status): bool
    {
        return $status !== null
            && $status !== OrderItemStatus::SERVED
            && $status !== OrderItemStatus::CANCELLED;
    }

    /**
     * A table has at most one active order (BR-16):
     * DRAFT, CONFIRMED, IN_PREPARATION or READY are active, SERVED/CANCELLED are not.
     */
    public function isActiveStatus(OrderStatus $status): bool
    {
        return in_array(
            $status->value,
            [OrderStatus::DRAFT->value, OrderStatus::CONFIRMED->value, OrderStatus::IN_PREPARATION->value, OrderStatus::READY->value],
            true,
        );
    }

    /**
     * BR-22: derive the order status from its items' statuses.
     *
     * - no item yet: DRAFT
     * - all items cancelled: CANCELLED
     * - all items served: SERVED
     * - some item started (IN_PREPARATION): IN_PREPARATION
     * - all remaining items ready: READY
     * - items still pending (order confirmed): CONFIRMED
     * - mixed active states: READY (order stays active)
     *
     * @param array<int, OrderItemStatus> $itemStatuses
     */
    public function deriveOrderStatusFromItems(array $itemStatuses): OrderStatus
    {
        if ($itemStatuses === []) {
            return OrderStatus::DRAFT;
        }

        $allCancelled = true;
        $allServed = true;
        $allReady = true;
        $hasInPreparation = false;
        $hasPending = false;

        foreach ($itemStatuses as $status) {
            if ($status !== OrderItemStatus::CANCELLED) {
                $allCancelled = false;
            }
            if ($status !== OrderItemStatus::SERVED) {
                $allServed = false;
            }
            if ($status !== OrderItemStatus::READY) {
                $allReady = false;
            }
            if ($status === OrderItemStatus::IN_PREPARATION) {
                $hasInPreparation = true;
            }
            if ($status === OrderItemStatus::PENDING) {
                $hasPending = true;
            }
        }

        if ($allCancelled) {
            return OrderStatus::CANCELLED;
        }
        if ($allServed) {
            return OrderStatus::SERVED;
        }
        if ($hasInPreparation) {
            return OrderStatus::IN_PREPARATION;
        }
        if ($allReady) {
            return OrderStatus::READY;
        }
        if ($hasPending) {
            return OrderStatus::CONFIRMED;
        }

        return OrderStatus::READY;
    }
}
