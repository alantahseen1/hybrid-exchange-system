<?php

namespace App\Http\Requests;

use App\Enums\GoldUnit;
use App\Models\TradeRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BazaarPriceStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'bazaar_price' => self::priceRules($this->goldUnit()),
        ];
    }

    /**
     * @return list<string>
     */
    public static function priceRules(?GoldUnit $unit): array
    {
        $decimals = $unit === GoldUnit::Mithqal ? GoldUnit::MITHQAL_PRICE_DECIMALS : 4;

        return ['required', 'numeric', 'gt:0', 'lte:1000000000', 'decimal:0,'.$decimals];
    }

    /** The price as it is saved: for one dollar or one gram. */
    public function storedPrice(): string
    {
        $price = (string) $this->validated('bazaar_price');

        return $this->goldUnit()?->toPricePerGram($price) ?? $price;
    }

    /** The bazaar price of gold is always the price of one mithqal. */
    private function goldUnit(): ?GoldUnit
    {
        $tradeRequest = $this->route('tradeRequest');

        return $tradeRequest instanceof TradeRequest && $tradeRequest->asset->isGold() ? GoldUnit::Mithqal : null;
    }
}
