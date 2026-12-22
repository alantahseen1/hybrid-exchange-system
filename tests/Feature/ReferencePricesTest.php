<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Client;
use App\Models\ExchangeRate;
use App\Models\User;
use Cron\CronExpression;
use Database\Seeders\AssetSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ReferencePricesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.realmarket.base_url' => 'https://realmarket.test/api',
            'services.realmarket.api_key' => 'test-secret-key',
            'services.exchangerate.open_url' => 'https://exchange.test/latest',
        ]);

        Http::preventStrayRequests();
        $this->seed(AssetSeeder::class);
    }

    public function test_fetch_command_saves_all_expected_prices_using_decimal_calculations(): void
    {
        $this->fakeSuccessfulApis();

        $this->artisan('prices:fetch')
            ->expectsOutput('Saved 6 reference prices.')
            ->assertExitCode(0);

        $prices = ExchangeRate::query()
            ->with('asset')
            ->get()
            ->keyBy(fn (ExchangeRate $rate): string => $rate->asset->code);

        $this->assertSame([
            'USD' => '1000.0000',
            'GOLD24K' => '1000.0000',
            'GOLD21K' => '875.0000',
            'GOLD18K' => '750.0000',
            'SILVER999' => '2000.0000',
            'SILVER925' => '1851.8519',
        ], $prices->map(fn (ExchangeRate $rate): string => $rate->price)->all());
        $this->assertArrayNotHasKey('IQD', $prices->all());
        $this->assertSame(6, $prices->count());
    }

    public function test_api_failure_saves_nothing_and_preserves_existing_prices(): void
    {
        $usd = Asset::query()->where('code', 'USD')->firstOrFail();
        $existing = ExchangeRate::query()->create([
            'asset_id' => $usd->id,
            'price' => '1450.0000',
            'fetched_at' => now()->subDay(),
        ]);

        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'exchange.test')) {
                return Http::response(['result' => 'success', 'rates' => ['IQD' => 1000]], 200);
            }

            return Http::response([
                'statusCode' => 500,
                'errors' => [['errorCode' => 'server_error']],
            ], 500);
        });

        $this->artisan('prices:fetch')->assertExitCode(1);

        $this->assertSame(1, ExchangeRate::query()->count());
        $this->assertSame($existing->id, ExchangeRate::query()->firstOrFail()->id);
    }

    public function test_invalid_api_data_saves_nothing(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'exchange.test')) {
                return Http::response(['result' => 'success', 'rates' => ['IQD' => 1000]], 200);
            }

            return Http::response([
                'symbolCode' => 'XAUUSD',
                'closePrice' => 'not-a-number',
            ], 200);
        });

        $this->artisan('prices:fetch')->assertExitCode(1);

        $this->assertSame(0, ExchangeRate::query()->count());
    }

    public function test_realmarket_401_is_not_retried_and_only_safe_error_data_is_logged(): void
    {
        $this->assertRealMarketFailureIsNotRetried(401, 'invalid_api_key');
    }

    public function test_realmarket_429_is_not_retried_and_only_safe_error_data_is_logged(): void
    {
        $this->assertRealMarketFailureIsNotRetried(429, 'quota_reached');
    }

    public function test_reference_prices_component_shows_only_latest_row_and_formats_iqd_without_decimals(): void
    {
        $usd = Asset::query()->where('code', 'USD')->firstOrFail();
        ExchangeRate::query()->create([
            'asset_id' => $usd->id,
            'price' => '123.0000',
            'fetched_at' => now()->subDay(),
        ]);
        ExchangeRate::query()->create([
            'asset_id' => $usd->id,
            'price' => '123456.6000',
            'fetched_at' => now(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('12,345,660 IQD')
            ->assertDontSee('123</td>')
            ->assertSee('per 100 USD')
            ->assertSee('Last updated:')
            ->assertSee('Reference prices only. Trades use the real local bazaar price confirmed by the office.')
            ->assertSee('Gold and silver markets close on weekends and holidays, so the last price may be from the previous trading day.')
            ->assertSee('https://www.exchangerate-api.com');
    }

    public function test_all_dashboards_show_price_table_and_empty_state_when_prices_are_unavailable(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Prices are not available yet.');

        $staff = User::factory()->create();
        $this->actingAs($staff, 'web')
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Prices are not available yet.');

        $client = Client::factory()->create();
        $this->actingAs($client, 'client')
            ->get('/client/dashboard')
            ->assertOk()
            ->assertSee('Prices are not available yet.');
    }

    public function test_all_pages_show_saved_prices_and_required_notes(): void
    {
        $usd = Asset::query()->where('code', 'USD')->firstOrFail();
        ExchangeRate::query()->create([
            'asset_id' => $usd->id,
            'price' => '1500.0000',
            'fetched_at' => now(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('150,000 IQD')
            ->assertSee('Reference prices only. Trades use the real local bazaar price confirmed by the office.')
            ->assertSee('Gold and silver markets close on weekends and holidays, so the last price may be from the previous trading day.');

        $staff = User::factory()->create();
        $this->actingAs($staff, 'web')
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('150,000 IQD')
            ->assertSee('Reference prices only. Trades use the real local bazaar price confirmed by the office.')
            ->assertSee('Gold and silver markets close on weekends and holidays, so the last price may be from the previous trading day.');

        $client = Client::factory()->create();
        $this->actingAs($client, 'client')
            ->get('/client/dashboard')
            ->assertOk()
            ->assertSee('150,000 IQD')
            ->assertSee('Reference prices only. Trades use the real local bazaar price confirmed by the office.')
            ->assertSee('Gold and silver markets close on weekends and holidays, so the last price may be from the previous trading day.');
    }

    public function test_gold_is_shown_per_mithqal_and_silver_per_gram(): void
    {
        $prices = ['GOLD24K' => '177254.5198', 'GOLD21K' => '155097.7048', 'GOLD18K' => '132940.8898', 'SILVER999' => '2078.4407'];
        foreach ($prices as $code => $price) {
            ExchangeRate::query()->create([
                'asset_id' => Asset::query()->where('code', $code)->firstOrFail()->id,
                'price' => $price,
                'fetched_at' => now(),
            ]);
        }

        $this->get('/')->assertOk()->assertSeeInOrder([
            'Gold 24K', '886,272.599 IQD', 'per mithqal (5 g)', '177,254.5198 IQD per gram',
            'Gold 21K', '775,488.524 IQD', 'per mithqal (5 g)', '155,097.7048 IQD per gram',
            'Gold 18K', '664,704.449 IQD', 'per mithqal (5 g)', '132,940.8898 IQD per gram',
            'Silver 999', '2,078.4407 IQD', 'per gram',
        ]);
        // The saved price stays the price of one gram.
        $this->assertDatabaseHas('exchange_rates', ['price' => '155097.7048']);
    }

    public function test_prices_are_cached_and_a_new_fetch_shows_the_new_prices(): void
    {
        ExchangeRate::query()->create([
            'asset_id' => Asset::query()->where('code', 'USD')->firstOrFail()->id,
            'price' => '1450.5000',
            'fetched_at' => now()->subDay(),
        ]);
        $this->get('/')->assertSee('145,050 IQD');

        DB::enableQueryLog();
        $this->get('/')->assertSee('145,050 IQD');
        $this->assertSame([], array_filter(
            array_column(DB::getQueryLog(), 'query'),
            static fn (string $query): bool => str_contains($query, 'exchange_rates'),
        ));

        $this->fakeSuccessfulApis();
        $this->artisan('prices:fetch')->assertExitCode(0);

        $this->get('/')
            ->assertSee('1,851.8519 IQD')
            ->assertDontSee('145,050 IQD');
    }

    public function test_a_recent_dollar_rate_is_used_again_and_fetched_after_six_hours(): void
    {
        $this->fakeSuccessfulApis();
        $this->artisan('prices:fetch')->expectsOutput('Saved 6 reference prices.');
        Http::assertSentCount(3);

        $this->travel(15)->minutes();
        $this->artisan('prices:fetch')->expectsOutput('Saved 5 reference prices.');
        Http::assertSentCount(5);

        $this->travel(6)->hours();
        $this->artisan('prices:fetch')->expectsOutput('Saved 6 reference prices.');
        Http::assertSentCount(8);
    }

    public function test_requests_stop_at_the_monthly_limit_and_start_again_next_month(): void
    {
        config(['services.realmarket.monthly_limit' => 3]);
        $this->travelTo('2026-12-22 10:00:00');
        $this->fakeSuccessfulApis();

        $this->artisan('prices:fetch')->assertExitCode(0);
        $this->artisan('prices:fetch')
            ->expectsOutputToContain('monthly_limit_reached')
            ->assertExitCode(1);
        $this->assertCount(3, Http::recorded(fn (Request $request): bool => str_contains($request->url(), 'realmarket.test')));
        $this->assertSame(6, ExchangeRate::query()->count());

        $this->travelTo('2027-01-01 00:00:00');
        $this->artisan('prices:fetch')->assertExitCode(0);
    }

    public function test_a_retry_counts_as_a_request(): void
    {
        config(['services.realmarket.retry_delay_ms' => 0]);
        Http::fake([
            'exchange.test/*' => Http::response(['result' => 'success', 'rates' => ['IQD' => 1000]]),
            'realmarket.test/*' => Http::response([], 500),
        ]);

        $this->artisan('prices:fetch')->assertExitCode(1);

        Http::assertSentCount(3);
        $this->assertSame(2, (int) Cache::get('realmarket-requests-'.now()->format('Y-m')));
    }

    public function test_the_schedule_stays_inside_the_monthly_plan(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event): bool => str_contains((string) $event->command, 'prices:fetch'));
        $this->assertCount(2, $events);

        // March 2027 has 31 days and the largest possible number of working days, 23.
        $runs = 0;
        for ($time = Carbon::parse('2027-03-01'); $time->month === 3; $time = $time->addMinutes(15)) {
            $runs += $events->filter(fn ($event): bool => (new CronExpression($event->expression))->isDue($time))->count();
        }

        $this->assertSame(4480, $runs * 2);
    }

    private function fakeSuccessfulApis(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'exchange.test')) {
                return Http::response([
                    'result' => 'success',
                    'rates' => ['IQD' => 1000],
                ], 200);
            }

            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return Http::response([
                'symbolCode' => $query['symbolCode'] ?? null,
                'closePrice' => ($query['symbolCode'] ?? null) === 'XAUUSD'
                    ? 31.1034768
                    : 62.2069536,
            ], 200);
        });
    }

    private function assertRealMarketFailureIsNotRetried(int $status, string $errorCode): void
    {
        Http::fake(function (Request $request) use ($status, $errorCode) {
            if (str_contains($request->url(), 'exchange.test')) {
                return Http::response([
                    'result' => 'success',
                    'rates' => ['IQD' => 1000],
                ], 200);
            }

            return Http::response([
                'statusCode' => $status,
                'errors' => [['errorCode' => $errorCode]],
            ], $status);
        });

        Log::shouldReceive('error')
            ->once()
            ->with('Reference price fetch failed.', [
                'status_code' => $status,
                'error_code' => $errorCode,
            ]);

        $this->artisan('prices:fetch')->assertExitCode(1);

        Http::assertSentCount(2);
        Http::assertSent(function (Request $request): bool {
            return ! str_contains($request->url(), 'test-secret-key');
        });
        $this->assertSame(0, ExchangeRate::query()->count());
    }
}
