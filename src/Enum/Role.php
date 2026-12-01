<?php

namespace App\Enum;

enum Role: string
{
    case GERANT = 'ROLE_GERANT';
    case SERVEUR = 'ROLE_SERVEUR';
    case CUISINE = 'ROLE_CUISINE';
}
