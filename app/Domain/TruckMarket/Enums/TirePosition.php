<?php

namespace App\Domain\TruckMarket\Enums;

enum TirePosition: string
{
    case FRONT = 'old';
    case REAR = 'orqa';
    case SPARE = 'zapas';
}
