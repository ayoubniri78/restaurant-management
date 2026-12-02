<?php

namespace App\Tests\Unit;

use App\Enum\PurchaseStatus;
use App\Service\PurchaseWorkflow;
use PHPUnit\Framework\TestCase;

class PurchaseWorkflowTest extends TestCase
{
    private PurchaseWorkflow $purchaseWorkflow;

    protected function setUp(): void
    {
        $this->purchaseWorkflow = new PurchaseWorkflow();
    }

    public function testPurchaseLifecycleTransitionsAreValid(): void
    {
        self::assertTrue($this->purchaseWorkflow->isValidPurchaseTransition(PurchaseStatus::DRAFT, PurchaseStatus::ORDERED));
        self::assertTrue($this->purchaseWorkflow->isValidPurchaseTransition(PurchaseStatus::ORDERED, PurchaseStatus::RECEIVED));
    }

    public function testPurchaseCanBeCancelledBeforeReception(): void
    {
        self::assertTrue($this->purchaseWorkflow->isValidPurchaseTransition(PurchaseStatus::DRAFT, PurchaseStatus::CANCELLED));
        self::assertTrue($this->purchaseWorkflow->isValidPurchaseTransition(PurchaseStatus::ORDERED, PurchaseStatus::CANCELLED));
    }

    public function testReceivedPurchaseCannotTransitionFurther(): void
    {
        self::assertFalse($this->purchaseWorkflow->isValidPurchaseTransition(PurchaseStatus::RECEIVED, PurchaseStatus::ORDERED));
        self::assertFalse($this->purchaseWorkflow->isValidPurchaseTransition(PurchaseStatus::RECEIVED, PurchaseStatus::CANCELLED));
    }

    public function testPurchaseCanBeCancelledOnlyBeforeBeingReceived(): void
    {
        self::assertTrue($this->purchaseWorkflow->canCancelPurchase(PurchaseStatus::DRAFT));
        self::assertTrue($this->purchaseWorkflow->canCancelPurchase(PurchaseStatus::ORDERED));

        self::assertFalse($this->purchaseWorkflow->canCancelPurchase(PurchaseStatus::RECEIVED));
        self::assertFalse($this->purchaseWorkflow->canCancelPurchase(PurchaseStatus::CANCELLED));
        self::assertFalse($this->purchaseWorkflow->canCancelPurchase(null));
    }
}
