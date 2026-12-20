<?php

namespace App\Enums;

enum EntityType: string
{
    case TradeRequest = 'trade_request';
    case Transaction = 'transaction';
    case ClientBalance = 'client_balance';
    case Client = 'client';
}
