<?php

namespace App\Http\Requests;

use App\Enums\AssetType;
use App\Enums\GoldUnit;
use App\Enums\TradeType;
use App\Http\Requests\Concerns\HasGoldUnit;
use App\Models\Asset;
use App\Support\DecimalNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TradeRequestStoreRequest extends FormRequest
{
    use HasGoldUnit;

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
            'trade_type' => ['required', Rule::enum(TradeType::class)],
            'asset_id' => [
                'required',
                'integer',
                'different:counter_asset_id',
                Rule::exists('assets', 'id'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($this->chosenAsset()?->canBeTraded() === false) {
                        $fail(__('The dinar is always the payment. Choose US Dollar as the asset: Buy to get dollars, Sell to get dinars.'));
                    }
                },
            ],
            'counter_asset_id' => [
                'required',
                'integer',
                Rule::exists('assets', 'id')->where(
                    fn ($query) => $query->where('asset_type', AssetType::Currency->value),
                ),
            ],
            'quantity' => [
                'required',
                'numeric',
                'gt:0',
                'lte:'.DecimalNumber::normalize(($this->goldUnit() ?? GoldUnit::Gram)->fromGrams(Asset::MAX_TRADE_QUANTITY)),
                'decimal:0,4',
            ],
            'quantity_unit' => $this->goldUnitRules(),
        ];
    }

    /** The quantity as it is saved: gold in grams, everything else as typed. */
    public function storedQuantity(): string
    {
        $quantity = (string) $this->validated('quantity');

        return $this->goldUnit()?->toGrams($quantity) ?? $quantity;
    }
}
