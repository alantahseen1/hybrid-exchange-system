<?php

namespace App\Console\Commands;

use App\Services\ReferencePriceException;
use App\Services\ReferencePriceUpdater;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class FetchReferencePrices extends Command
{
    protected $signature = 'prices:fetch';

    protected $description = 'Fetch and save the latest reference prices.';

    public function handle(ReferencePriceUpdater $updater): int
    {
        try {
            $count = $updater->update();
        } catch (ReferencePriceException $exception) {
            Log::error('Reference price fetch failed.', [
                'status_code' => $exception->statusCode,
                'error_code' => $exception->errorCode,
            ]);

            $this->error($exception->safeSummary());

            return self::FAILURE;
        }

        $this->info('Saved '.$count.' reference prices.');

        return self::SUCCESS;
    }
}
