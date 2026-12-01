<?php

namespace App\Service;

use App\Enum\InventoryStatus;

class InventoryWorkflow
{
    /** Inventory lifecycle: OPEN > VALIDATED. A validated inventory is immutable (BR-21). */
    public function isValidTransition(InventoryStatus $from, InventoryStatus $to): bool
    {
        return $from === InventoryStatus::OPEN && $to === InventoryStatus::VALIDATED;
    }

    public function isMutable(InventoryStatus $status): bool
    {
        return $status === InventoryStatus::OPEN;
    }
}
