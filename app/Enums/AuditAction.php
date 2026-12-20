<?php

namespace App\Enums;

enum AuditAction: string
{
    case RequestSent = 'request_sent';
    case PriceSent = 'price_sent';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
    case WalkInTradeRecorded = 'walk_in_trade_recorded';
    case ClientCreated = 'client_created';
    case BalanceAdded = 'balance_added';
}
