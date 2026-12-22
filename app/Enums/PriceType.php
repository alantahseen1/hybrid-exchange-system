<?php

namespace App\Enums;

enum PriceType: string
{
    /** From the internet. Only shown. */
    case Reference = 'reference';

    /** The office buys dollars from the client. */
    case OfficeBuy = 'office_buy';

    /** The office sells dollars to the client. */
    case OfficeSell = 'office_sell';
}
