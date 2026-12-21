<?php

namespace App\Http\Requests;

use App\Enums\AssetType;
use App\Enums\TradeType;
use App\Models\Asset;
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
            'asset_id' => ['required', 'integer', 'different:counter_asset_id', Rule::exists('assets', 'id')],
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
                'lte:'.$this->maxQuantity(),
                'decimal:0,4',
            ],
        ];
    }

    private function maxQuantity(): string
    {
        $assetId = $this->input('asset_id');
        $asset = is_int($assetId) || is_string($assetId) ? Asset::query()->find($assetId) : null;

        return $asset?->maxTradeQuantity() ?? Asset::MAX_TRADE_QUANTITY;
    }
}
