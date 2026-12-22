<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Both prices are for 100 dollars.
 */
class OfficePriceStoreRequest extends FormRequest
{
    /** The limits catch the price of 1 dollar typed by mistake, which would make every shown price 100 times too low. */
    public const int MIN_PRICE = 10_000;

    public const int MAX_PRICE = 10_000_000;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $priceRules = ['required', 'numeric', 'min:'.self::MIN_PRICE, 'max:'.self::MAX_PRICE, 'decimal:0,2'];

        return [
            'office_buy' => $priceRules,
            // Also catches two prices typed in the wrong fields.
            'office_sell' => [...$priceRules, 'gte:office_buy'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $wrongUnit = __('Type the price of 100 dollars, for example 168000.');

        return [
            'office_buy.min' => $wrongUnit,
            'office_sell.min' => $wrongUnit,
            'office_buy.max' => $wrongUnit,
            'office_sell.max' => $wrongUnit,
            'office_sell.gte' => __('The selling price cannot be lower than the buying price.'),
        ];
    }
}
