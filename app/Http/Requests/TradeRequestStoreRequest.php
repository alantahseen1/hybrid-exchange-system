<?php

namespace App\Http\Requests;

use App\Enums\AssetType;
use App\Enums\TradeType;
use App\Models\Asset;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TradeRequestStoreRequest extends FormRequest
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
            'trade_type' => ['required', Rule::enum(TradeType::class)],
            'asset_id' => [
                'required',
                'integer',
                'different:counter_asset_id',
                Rule::exists('assets', 'id'),
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (Asset::query()->find($value)?->canBeTraded() === false) {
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
                'lte:'.Asset::MAX_TRADE_QUANTITY,
                'decimal:0,4',
            ],
        ];
    }
}
