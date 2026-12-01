<?php

namespace App\Enum;

enum PurchaseStatus: string
{
    case DRAFT = 'DRAFT';
    case ORDERED = 'ORDERED';
    case RECEIVED = 'RECEIVED';
    case CANCELLED = 'CANCELLED';
}
