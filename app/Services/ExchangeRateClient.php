<?php

namespace App\Services;

use App\Support\DecimalNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use JsonException;

class ExchangeRateClient
{
    public function usdToIqd(): string
    {
        $url = config('services.exchangerate.open_url');

        if (! is_string($url) || $url === '') {
            throw new ReferencePriceException(null, 'configuration_error');
        }

        try {
            $response = Http::acceptJson()
                ->timeout((int) config('services.exchangerate.timeout', 10))
                ->retry(
                    (int) config('services.exchangerate.retry_attempts', 2),
                    (int) config('services.exchangerate.retry_delay_ms', 1000),
                    static fn ($exception): bool => ! (
                        $exception instanceof RequestException
                        && in_array($exception->response->status(), [401, 429], true)
                    ),
                    throw: false,
                )
                ->get($url);
        } catch (ConnectionException) {
            throw new ReferencePriceException(null, 'connection_error');
        }

        if (! $response->successful()) {
            throw new ReferencePriceException($response->status(), 'unknown_error');
        }

        try {
            $payload = json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ReferencePriceException($response->status(), 'invalid_response');
        }

        $iqdRate = DecimalNumber::extractJsonNumber($response->body(), 'IQD');

        if (
            ! is_array($payload)
            || ($payload['result'] ?? null) !== 'success'
            || ! is_array($payload['rates'] ?? null)
            || (! is_int($payload['rates']['IQD'] ?? null) && ! is_float($payload['rates']['IQD'] ?? null))
            || $iqdRate === null
            || ! DecimalNumber::isPositive($iqdRate)
        ) {
            throw new ReferencePriceException($response->status(), 'invalid_response');
        }

        return $iqdRate;
    }
}
