<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasGoldUnit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientBalanceStoreRequest extends FormRequest
{
    use HasGoldUnit;

    /** Far more than a real entry, so that a typing mistake cannot fill the balance. */
    public const string MAX_AMOUNT = '1000000000000';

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
            'asset_id' => ['required', 'integer', Rule::exists('assets', 'id')],
            'amount' => ['required', 'numeric', 'gt:0', 'lte:'.self::MAX_AMOUNT, 'decimal:0,4'],
            'quantity_unit' => $this->goldUnitRules(),
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** The amount as it is saved: gold in grams, everything else as typed. */
    public function storedAmount(): string
    {
        $amount = (string) $this->validated('amount');

        return $this->goldUnit()?->toGrams($amount) ?? $amount;
    }
}
