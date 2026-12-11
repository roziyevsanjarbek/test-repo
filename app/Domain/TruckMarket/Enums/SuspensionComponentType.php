<?php

namespace App\Domain\TruckMarket\Enums;

enum SuspensionComponentType: string
{
    case SHOCK_ABSORBER = 'amortizator';
    case LEAF_SPRING = 'ressora';
    case HUB = 'stupitsa';
    case TIE_ROD = 'rul_tyagasi';
    case JOINT = 'sharnir';
    case BEARING = 'podshipnik';
    case DRIVESHAFT = 'kardan';
    case OTHER = 'boshqa';
}
