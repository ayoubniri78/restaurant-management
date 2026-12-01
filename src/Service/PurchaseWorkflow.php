<?php

namespace App\Service;

use App\Enum\PurchaseStatus;

class PurchaseWorkflow
{
    /**
     * Purchase lifecycle: DRAFT > ORDERED > RECEIVED, plus CANCELLED before reception.
     * RECEIVED is terminal and immutable once received (BR-21).
     *
     * @var array<string, list<string>>
     */
    private const PURCHASE_TRANSITIONS = [
        PurchaseStatus::DRAFT->value => [PurchaseStatus::ORDERED->value, PurchaseStatus::CANCELLED->value],
        PurchaseStatus::ORDERED->value => [PurchaseStatus::RECEIVED->value, PurchaseStatus::CANCELLED->value],
        PurchaseStatus::RECEIVED->value => [],
        PurchaseStatus::CANCELLED->value => [],
    ];

    public function isValidPurchaseTransition(PurchaseStatus $from, PurchaseStatus $to): bool
    {
        $allowed = self::PURCHASE_TRANSITIONS[$from->value] ?? [];

        return in_array($to->value, $allowed, true);
    }

    /**
     * A purchase can be cancelled only before it has been received (BR-21).
     */
    public function canCancelPurchase(?PurchaseStatus $status): bool
    {
        return $status !== null && $status !== PurchaseStatus::RECEIVED && $status !== PurchaseStatus::CANCELLED;
    }
}
