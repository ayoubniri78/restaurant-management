<?php

namespace App\Enum;

enum LossReason: string
{
    case EXPIRED = 'EXPIRED';
    case DAMAGED = 'DAMAGED';
    case KITCHEN_ERROR = 'KITCHEN_ERROR';
    case WASTE = 'WASTE';
}
