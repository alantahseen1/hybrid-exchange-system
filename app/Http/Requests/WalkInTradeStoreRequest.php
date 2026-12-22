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
            'agreed_price' => BazaarPriceStoreRequest::priceRules($this->goldUnit()),
        ];
    }

    /** The agreed price as it is saved. For gold, it is typed for the same unit as the quantity. */
    public function storedPrice(): string
    {
        $price = (string) $this->validated('agreed_price');

        return $this->goldUnit()?->toPricePerGram($price) ?? $price;
    }
}
