<?php

namespace App\Http\Controllers;

use App\Http\Requests\OfficePriceStoreRequest;
use App\Services\OfficeDollarPrices;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class OfficePriceController extends Controller
{
    private const int HISTORY_ROWS = 10;

    public function __construct(private readonly OfficeDollarPrices $officePrices) {}

    public function index(): View
    {
        return view('office-prices.index', ['history' => $this->officePrices->history(self::HISTORY_ROWS)]);
    }

    public function store(OfficePriceStoreRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->officePrices->save(
            OfficeDollarPrices::forOne((string) $data['office_buy']),
            OfficeDollarPrices::forOne((string) $data['office_sell']),
        );

        return redirect()
            ->route('office-prices.index')
            ->with('success', __('Office prices saved.'));
    }
}
