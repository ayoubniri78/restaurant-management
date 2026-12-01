<?php

namespace App\Enum;

enum OrderStatus: string
{
    case DRAFT = 'DRAFT';
    case CONFIRMED = 'CONFIRMED';
    case IN_PREPARATION = 'IN_PREPARATION';
    case READY = 'READY';
    case SERVED = 'SERVED';
    case CANCELLED = 'CANCELLED';
}
