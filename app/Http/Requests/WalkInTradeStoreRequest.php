<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Uses the same asset and quantity rules as a client trade request, and the same price rules as the bazaar price.
 */
class WalkInTradeStoreRequest extends TradeRequestStoreRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'agreed_price' => BazaarPriceStoreRequest::PRICE_RULES,
        ];
    }
}
