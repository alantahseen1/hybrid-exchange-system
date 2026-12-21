<?php

namespace App\Services;

use App\Support\DecimalNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use JsonException;

class RealMarketClient
{
    public function closePrice(string $symbolCode): string
    {
        $baseUrl = config('services.realmarket.base_url');
        $apiKey = config('services.realmarket.api_key');

        if (! is_string($baseUrl) || $baseUrl === '' || ! is_string($apiKey) || $apiKey === '') {
            throw new ReferencePriceException(null, 'configuration_error');
        }

        try {
            $response = Http::acceptJson()
                ->timeout((int) config('services.realmarket.timeout', 10))
                ->retry(
                    (int) config('services.realmarket.retry_attempts', 2),
                    (int) config('services.realmarket.retry_delay_ms', 1000),
                    static fn ($exception): bool => ! $exception instanceof ReferencePriceException && ! (
                        $exception instanceof RequestException
                        && in_array($exception->response->status(), [401, 429], true)
                    ),
                    throw: false,
                )
                ->beforeSending(fn () => $this->countRequest())
                ->get(rtrim($baseUrl, '/').'/price', [
                    'apiKey' => $apiKey,
                    'symbolCode' => $symbolCode,
                    'timeFrame' => 'M1',
                ]);
        } catch (ConnectionException) {
            throw new ReferencePriceException(null, 'connection_error');
        }

        if (! $response->successful()) {
            throw new ReferencePriceException($response->status(), $this->errorCode($response));
        }

        try {
            $payload = json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ReferencePriceException($response->status(), 'invalid_response');
        }

        $closePrice = DecimalNumber::extractJsonNumber($response->body(), 'closePrice');

        if (
            ! is_array($payload)
            || ($payload['symbolCode'] ?? null) !== $symbolCode
            || (! is_int($payload['closePrice'] ?? null) && ! is_float($payload['closePrice'] ?? null))
            || $closePrice === null
            || ! DecimalNumber::isPositive($closePrice)
        ) {
            throw new ReferencePriceException($response->status(), 'invalid_response');
        }

        return $closePrice;
    }

    /**
     * Runs before every attempt, including retries, so the monthly limit of the plan is never passed.
     */
    private function countRequest(): void
    {
        $key = 'realmarket-requests-'.now()->format('Y-m');
        Cache::add($key, 0, now()->addDays(32));

        if (Cache::increment($key) > (int) config('services.realmarket.monthly_limit')) {
            throw new ReferencePriceException(null, 'monthly_limit_reached');
        }
    }

    private function errorCode(Response $response): string
    {
        try {
            $payload = json_decode($response->body(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return 'unknown_error';
        }

        $errors = is_array($payload) && is_array($payload['errors'] ?? null)
            ? $payload['errors']
            : [];

        foreach ($errors as $error) {
            if (is_array($error) && is_string($error['errorCode'] ?? null)) {
                return $error['errorCode'];
            }
        }

        return 'unknown_error';
    }
}
