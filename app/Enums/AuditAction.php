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

    public function label(): string
    {
        return match ($this) {
            self::RequestSent => 'Request sent',
            self::PriceSent => 'Price sent',
            self::Accepted => 'Price accepted',
            self::Rejected => 'Price rejected',
            self::Cancelled => 'Request cancelled',
            self::Completed => 'Trade completed',
            self::WalkInTradeRecorded => 'Walk-in trade recorded',
            self::ClientCreated => 'Client created',
            self::BalanceAdded => 'Balance added',
        };
    }
}
