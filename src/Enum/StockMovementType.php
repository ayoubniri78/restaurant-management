<?php

namespace App\Enum;

enum StockMovementType: string
{
    case PURCHASE = 'PURCHASE';
    case CONSUMPTION = 'CONSUMPTION';
    case LOSS = 'LOSS';
    case ADJUSTMENT = 'ADJUSTMENT';
}
