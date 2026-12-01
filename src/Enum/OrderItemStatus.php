<?php

namespace App\Enum;

enum OrderItemStatus: string
{
    case PENDING = 'PENDING';
    case IN_PREPARATION = 'IN_PREPARATION';
    case READY = 'READY';
    case SERVED = 'SERVED';
    case CANCELLED = 'CANCELLED';
}
