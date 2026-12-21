<?php

namespace App\Http\Requests;

use App\Enums\TradeType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionIndexRequest extends FormRequest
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
        $dateFrom = $this->input('date_from');

        return [
            'search' => ['nullable', 'string', 'max:255'],
            'customer' => ['nullable', Rule::in(['client', 'walk_in'])],
            'trade_type' => ['nullable', Rule::enum(TradeType::class)],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when(is_string($dateFrom) && $dateFrom !== '', ['after_or_equal:date_from']),
            ],
        ];
    }
}
