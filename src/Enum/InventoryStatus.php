<?php

namespace App\Enum;

enum InventoryStatus: string
{
    case OPEN = 'OPEN';
    case VALIDATED = 'VALIDATED';
}
