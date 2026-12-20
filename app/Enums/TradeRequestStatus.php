<?php

namespace App\Enums;

enum TradeRequestStatus: string
{
    case New = 'new';
    case PriceSent = 'price_sent';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
}
