<?php

namespace App\Enums;

enum AssetType: string
{
    case Currency = 'currency';
    case Gold = 'gold';
    case Silver = 'silver';
}
