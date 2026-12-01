<?php

namespace App\Tests\Unit;

use App\Enum\InventoryStatus;
use App\Service\InventoryWorkflow;
use PHPUnit\Framework\TestCase;

class InventoryWorkflowTest extends TestCase
{
    private InventoryWorkflow $inventoryWorkflow;

    protected function setUp(): void
    {
        $this->inventoryWorkflow = new InventoryWorkflow();
    }

    public function testOpenCanBeValidated(): void
    {
        self::assertTrue($this->inventoryWorkflow->isValidTransition(InventoryStatus::OPEN, InventoryStatus::VALIDATED));
    }

    public function testValidatedInventoryCannotTransition(): void
    {
        self::assertFalse($this->inventoryWorkflow->isValidTransition(InventoryStatus::VALIDATED, InventoryStatus::OPEN));
        self::assertFalse($this->inventoryWorkflow->isValidTransition(InventoryStatus::VALIDATED, InventoryStatus::VALIDATED));
    }

    public function testOnlyOpenInventoryIsMutable(): void
    {
        self::assertTrue($this->inventoryWorkflow->isMutable(InventoryStatus::OPEN));
        self::assertFalse($this->inventoryWorkflow->isMutable(InventoryStatus::VALIDATED));
    }
}
