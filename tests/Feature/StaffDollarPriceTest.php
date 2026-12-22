<?php

namespace Tests\Feature;

use App\Enums\PriceType;
use App\Enums\TradeRequestStatus;
use App\Models\Asset;
use App\Models\Client;
use App\Models\ClientBalance;
use App\Models\ExchangeRate;
use App\Models\Role;
use App\Models\TradeRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ExchangeRateClient;
use App\Services\RealMarketClient;
use App\Services\ReferencePriceUpdater;
use Database\Seeders\AssetSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The dollar price typed by staff decides every dollar trade, and it replaces the internet rate on the website.
 * The internet price (1,513.3017 here) is only shown.
 */
class StaffDollarPriceTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, AssetSeeder::class]);

        $this->staff = User::factory()->create(['role_id' => Role::query()->where('name', 'Employee')->sole()->id]);
        $this->client = Client::factory()->create();

        ExchangeRate::query()->create(['asset_id' => $this->assetId('USD'), 'price' => '1513.3017', 'fetched_at' => now()]);
        $this->setBalance('USD', '1000');
        $this->setBalance('IQD', '1000000');
    }

    /**
     * @return array<string, array{string, string, string, string, string}>
     */
    public static function dollarTrades(): array
    {
        return [
            'dinar to dollar at 1,750' => ['buy', '1750', '175000.0000', '1100.0000', '825000.0000'],
            'dollar to dinar at 1,700' => ['sell', '1700', '170000.0000', '900.0000', '1170000.0000'],
            'price with decimals' => ['sell', '1687.5', '168750.0000', '900.0000', '1168750.0000'],
        ];
    }

    #[DataProvider('dollarTrades')]
    public function test_a_client_request_uses_the_dollar_price_typed_by_staff(string $type, string $price, string $total, string $dollars, string $dinars): void
    {
        $this->actingAs($this->client, 'client')->post(route('client.trade-requests.store'), [
            'trade_type' => $type,
            'asset_id' => $this->assetId('USD'),
            'counter_asset_id' => $this->assetId('IQD'),
            'quantity' => '100',
        ])->assertSessionHasNoErrors();
        $request = TradeRequest::query()->sole();
        $this->assertSame('1513.3017', $request->reference_price);
        $this->assertNull($request->bazaar_price);

        $this->actingAs($this->staff, 'web')
            ->post(route('trade-requests.price.store', $request), ['bazaar_price' => $price])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->client, 'client')
            ->get(route('client.trade-requests.show', $request))
            ->assertOk()
            ->assertSee(number_format((int) $total).' IQD');
        $this->post(route('client.trade-requests.accept', $request))->assertSessionHasNoErrors();

        // A new internet price before completion changes nothing.
        ExchangeRate::query()->create(['asset_id' => $this->assetId('USD'), 'price' => '9999', 'fetched_at' => now()->addMinute()]);
        $this->actingAs($this->staff, 'web')
            ->post(route('trade-requests.complete', $request))
            ->assertSessionHasNoErrors();

        $this->assertSame(TradeRequestStatus::Completed, $request->refresh()->status);
        $this->assertSame($total, Transaction::query()->sole()->total_amount);
        $this->assertSame($dollars, $this->balance('USD'));
        $this->assertSame($dinars, $this->balance('IQD'));
    }

    #[DataProvider('dollarTrades')]
    public function test_a_walk_in_trade_uses_the_dollar_price_typed_by_staff(string $type, string $price, string $total): void
    {
        $confirm = $this->actingAs($this->staff, 'web')->post(route('transactions.walk-in.preview'), [
            'trade_type' => $type,
            'asset_id' => $this->assetId('USD'),
            'counter_asset_id' => $this->assetId('IQD'),
            'quantity' => '100',
            'agreed_price' => $price,
        ])->assertSessionHasNoErrors()->headers->get('Location');
        $this->post($confirm)->assertSessionHasNoErrors();

        $this->assertSame($total, Transaction::query()->sole()->total_amount);
        $this->assertSame('1000.0000', $this->balance('USD'));
        $this->assertSame('1000000.0000', $this->balance('IQD'));
    }

    public function test_a_client_cannot_set_the_dollar_price(): void
    {
        $this->actingAs($this->client, 'client')->post(route('client.trade-requests.store'), [
            'trade_type' => 'buy',
            'asset_id' => $this->assetId('USD'),
            'counter_asset_id' => $this->assetId('IQD'),
            'quantity' => '100',
            'bazaar_price' => '1',
            'reference_price' => '1',
        ])->assertSessionHasNoErrors();
        $request = TradeRequest::query()->sole();

        $this->post(route('trade-requests.price.store', $request), ['bazaar_price' => '1']);

        $request->refresh();
        $this->assertNull($request->bazaar_price);
        $this->assertSame('1513.3017', $request->reference_price);
        $this->assertSame(TradeRequestStatus::New, $request->status);
    }

    public function test_the_office_prices_replace_the_internet_dollar_rate_on_every_price_table(): void
    {
        $this->get('/')->assertOk()
            ->assertSeeInOrder(['US Dollar', '151,330.17 IQD', 'per 100 USD, internet rate'])
            ->assertDontSee('The office buys')
            ->assertDontSee('Internet rate for 100 dollars:');

        $this->saveOfficePrices('1700', '1750');
        $this->saveOfficePrices('1705.5', '1755');

        $this->get(route('office-prices.index'))->assertOk()
            ->assertSee('170,550 IQD')->assertSee('175,500 IQD')
            ->assertSee('170,000 IQD')->assertSee('175,000 IQD')
            ->assertSee('value="170550"', false);

        $staff = $this->get(route('dashboard'));
        $client = $this->actingAs($this->client, 'client')->get(route('client.dashboard'));

        foreach ([$this->get('/'), $staff, $client, $this->get(route('client.trade-requests.create'))] as $page) {
            $page->assertOk()
                ->assertSeeInOrder(['US Dollar', 'per 100 USD', '170,550 IQD', 'The office buys', '175,500 IQD', 'The office sells'])
                ->assertDontSee('175,000 IQD')
                ->assertDontSee('per 100 USD, internet rate')
                // The internet rate is only in the small text, with its time.
                ->assertSee('Internet rate for 100 dollars: 151,330.17 IQD');
        }
    }

    public function test_gold_and_silver_are_calculated_with_the_office_selling_price(): void
    {
        // The world prices here are 100 dollars for a gram of gold and 1 dollar for a gram of silver.
        $this->saveInternetPrice('GOLD24K', '151330.1700');
        $this->saveInternetPrice('SILVER999', '1513.3017');
        $internetWarning = 'The internet dollar rate is usually lower than the bazaar rate';
        $officeNote = 'Gold and silver are calculated with the world price and the office selling price of the dollar.';

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Gold 24K', '756,650.85 IQD', '151,330.17 IQD per gram', 'Silver 999', '1,513.3017 IQD'])
            ->assertSee($internetWarning)
            ->assertDontSee($officeNote);

        // Every new office price changes gold and silver immediately, without a new fetch.
        foreach ([
            ['1700', '1750', '875,000 IQD', '175,000 IQD per gram', '1,750 IQD'],
            ['1680', '1820', '910,000 IQD', '182,000 IQD per gram', '1,820 IQD'],
        ] as [$buy, $sell, $mithqal, $gram, $silver]) {
            $this->saveOfficePrices($buy, $sell);
            $this->get('/')->assertOk()
                ->assertSeeInOrder(['Gold 24K', $mithqal, 'per mithqal (5 g)', $gram, 'Silver 999', $silver, 'per gram'])
                ->assertDontSee('756,650.85 IQD')
                ->assertSee($officeNote)
                ->assertDontSee($internetWarning);
        }
    }

    public function test_a_new_request_saves_the_same_reference_price_that_the_website_shows(): void
    {
        $this->saveInternetPrice('GOLD24K', '151330.1700');
        $this->saveOfficePrices('1700', '1750');

        foreach ([
            ['buy', 'USD', 'IQD', '1750.0000'],
            ['sell', 'USD', 'IQD', '1700.0000'],
            ['buy', 'GOLD24K', 'IQD', '175000.0000'],
            ['sell', 'GOLD24K', 'IQD', '175000.0000'],
            // In dollars the world price stays the same, whatever the office asks for a dollar.
            ['buy', 'GOLD24K', 'USD', '100.0000'],
        ] as [$type, $asset, $counterAsset, $expected]) {
            $this->sendRequest($type, $asset, $counterAsset)->assertSessionHasNoErrors();
            $this->assertSame($expected, TradeRequest::query()->latest('id')->firstOrFail()->reference_price, "$type $asset $counterAsset");
        }
    }

    public function test_office_prices_work_before_the_first_internet_prices(): void
    {
        ExchangeRate::query()->delete();
        $this->saveOfficePrices('1700', '1750');

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['US Dollar', '170,000 IQD', '175,000 IQD'])
            ->assertDontSee('Prices are not available yet.')
            ->assertDontSee('Gold is shown at the world price')
            ->assertDontSee('Internet rate for 100 dollars:');
        $this->sendRequest('buy', 'USD', 'IQD')->assertSessionHasNoErrors();
        $this->sendRequest('buy', 'GOLD24K', 'IQD')->assertSessionHasErrors('reference_price');
        $this->assertSame('1750.0000', TradeRequest::query()->sole()->reference_price);
    }

    public function test_wrong_office_prices_are_refused(): void
    {
        $this->actingAs($this->staff, 'web');

        foreach ([['175000', '170000'], ['0', '170000'], ['-170000', '170000'], ['abc', '170000'], ['170000', ''], ['', ''], ['170000.123', '175000'], ['170000', '99999999']] as [$buy, $sell]) {
            $this->post(route('office-prices.store'), ['office_buy' => $buy, 'office_sell' => $sell])->assertSessionHasErrors();
        }
        $this->post(route('office-prices.store'), ['office_buy' => '175000', 'office_sell' => '170000'])
            ->assertSessionHasErrors(['office_sell' => 'The selling price cannot be lower than the buying price.']);
        // The price of 1 dollar typed by mistake.
        $this->post(route('office-prices.store'), ['office_buy' => '1680', 'office_sell' => '1690'])->assertSessionHasErrors([
            'office_buy' => 'Type the price of 100 dollars, for example 168000.',
            'office_sell' => 'Type the price of 100 dollars, for example 168000.',
        ]);

        $this->assertSame(1, ExchangeRate::query()->count());
    }

    public function test_clients_and_visitors_cannot_open_or_save_office_prices(): void
    {
        $this->get(route('office-prices.index'))->assertRedirect();
        $this->post(route('office-prices.store'), ['office_buy' => '1', 'office_sell' => '2'])->assertRedirect();
        $this->actingAs($this->client, 'client');
        $this->get(route('office-prices.index'))->assertRedirect();
        $this->post(route('office-prices.store'), ['office_buy' => '1', 'office_sell' => '2'])->assertRedirect();

        $this->assertSame(1, ExchangeRate::query()->count());
    }

    public function test_office_prices_are_filled_in_for_staff_by_the_side_of_the_trade(): void
    {
        $this->saveOfficePrices('1700', '1750');

        foreach (['buy' => '1750', 'sell' => '1700'] as $type => $price) {
            $request = $this->createRequest($type, 'USD');
            $this->get(route('trade-requests.show', $request))->assertOk()
                ->assertSee('value="'.$price.'"', false)
                ->assertSee('Office price saved at');
        }

        $this->get(route('trade-requests.show', $this->createRequest('buy', 'GOLD21K')))->assertOk()
            ->assertDontSee('value="1750"', false)
            ->assertDontSee('Office price saved at');
        $this->get(route('transactions.walk-in.create'))->assertOk()
            ->assertSee('data-buy="1750"', false)
            ->assertSee('data-sell="1700"', false);
    }

    public function test_the_saved_internet_prices_never_contain_an_office_price(): void
    {
        $this->travel(1)->minutes();
        $this->saveOfficePrices('1700', '1750');

        // A fetch uses the saved internet rate again: 3110.34768 / 31.1034768 x 1513.3017.
        $this->mock(ExchangeRateClient::class)->shouldNotReceive('usdToIqd');
        $this->mock(RealMarketClient::class)->shouldReceive('closePrice')->twice()->andReturn('3110.34768');
        $this->app->make(ReferencePriceUpdater::class)->update();

        $gold = ExchangeRate::query()->where('asset_id', $this->assetId('GOLD24K'))->sole();
        $this->assertSame('151330.1700', $gold->price);
        $this->assertSame(PriceType::Reference, $gold->price_type);
        // The website shows the new world price with the office price: 100 x 1750 x 5.
        $this->assertDatabaseHas('exchange_rates', ['price_type' => 'office_sell', 'price' => '1750']);
        $this->get('/')->assertSee('875,000 IQD')->assertSee('Internet rate for 100 dollars: 151,330.17 IQD');
    }

    private function saveInternetPrice(string $code, string $price): void
    {
        ExchangeRate::query()->create(['asset_id' => $this->assetId($code), 'price' => $price, 'fetched_at' => now()]);
    }

    private function sendRequest(string $type, string $asset, string $counterAsset): TestResponse
    {
        return $this->actingAs($this->client, 'client')->post(route('client.trade-requests.store'), [
            'trade_type' => $type,
            'asset_id' => $this->assetId($asset),
            'counter_asset_id' => $this->assetId($counterAsset),
            'quantity' => '1',
        ]);
    }

    /** The prices are for 1 dollar. The form takes the price of 100 dollars. */
    private function saveOfficePrices(string $buy, string $sell): void
    {
        $this->actingAs($this->staff, 'web')
            ->post(route('office-prices.store'), ['office_buy' => bcmul($buy, '100', 2), 'office_sell' => bcmul($sell, '100', 2)])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('office-prices.index'));
    }

    private function createRequest(string $type, string $code): TradeRequest
    {
        return TradeRequest::query()->create([
            'client_id' => $this->client->id,
            'trade_type' => $type,
            'asset_id' => $this->assetId($code),
            'counter_asset_id' => $this->assetId('IQD'),
            'quantity' => '10',
            'reference_price' => '1513.3017',
            'client_decision' => 'pending',
            'status' => 'new',
        ]);
    }

    private function assetId(string $code): int
    {
        return Asset::query()->where('code', $code)->sole()->id;
    }

    private function setBalance(string $code, string $amount): void
    {
        ClientBalance::query()->create(['client_id' => $this->client->id, 'asset_id' => $this->assetId($code), 'amount' => $amount]);
    }

    private function balance(string $code): string
    {
        return ClientBalance::query()->where('client_id', $this->client->id)->where('asset_id', $this->assetId($code))->sole()->amount;
    }
}
