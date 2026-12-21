<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BazaarPriceStoreRequest extends FormRequest
{
    public const array PRICE_RULES = ['required', 'numeric', 'gt:0', 'lte:1000000000', 'decimal:0,4'];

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
            'bazaar_price' => self::PRICE_RULES,
        ];
    }
}
