<?php

namespace App\Http\Requests\Concerns;

use App\Enums\GoldUnit;
use App\Models\Asset;
use Closure;
use Illuminate\Validation\Rule;

/**
 * For forms with an asset_id and an amount, where an amount of gold can be typed in mithqal or in grams.
 */
trait HasGoldUnit
{
    /** The unit of the typed amount of gold, or null when the asset is not gold. Without a choice it is grams. */
    public function goldUnit(): ?GoldUnit
    {
        if ($this->chosenAsset()?->isGold() !== true) {
            return null;
        }

        $unit = $this->input('quantity_unit');

        return (is_string($unit) ? GoldUnit::tryFrom($unit) : null) ?? GoldUnit::Gram;
    }

    protected function chosenAsset(): ?Asset
    {
        return once(function (): ?Asset {
            $id = $this->input('asset_id');

            return is_scalar($id) ? Asset::query()->find($id) : null;
        });
    }

    /**
     * @return array<mixed>
     */
    protected function goldUnitRules(): array
    {
        return [
            'nullable',
            Rule::enum(GoldUnit::class),
            function (string $attribute, mixed $value, Closure $fail): void {
                if ($value === GoldUnit::Mithqal->value && $this->goldUnit() === null) {
                    $fail(__('Only gold can be entered in mithqal.'));
                }
            },
        ];
    }
}
