<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\ChatMessage;
use App\Models\Client;
use App\Models\ClientBalance;
use App\Models\ExchangeRate;
use App\Models\Role;
use App\Models\TradeRequest;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\AssetSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Gold is typed and shown in mithqal (5 g), and saved in grams with the price of one gram. */
class GoldUnitTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, AssetSeeder::class]);
        $this->staff = User::factory()->create(['role_id' => Role::query()->where('name', 'Employee')->value('id')]);
        $this->client = Client::factory()->create(['created_by' => $this->staff->id]);

        foreach (['USD' => '1700', 'GOLD18K' => '150000', 'SILVER999' => '3000'] as $code => $price) {
            ExchangeRate::query()->create(['asset_id' => $this->asset($code)->id, 'price' => $price, 'fetched_at' => now()]);
        }
    }

    public function test_a_client_buys_80_mithqal_and_the_whole_trade_uses_the_price_per_mithqal(): void
    {
        $this->asClient()->post(route('client.trade-requests.store'), $this->trade(['quantity' => '80', 'quantity_unit' => 'mithqal']))
            ->assertSessionHasNoErrors();

        $request = TradeRequest::query()->sole();
        $this->assertSame('400.0000', $request->quantity);
        $this->assertSame('150000.0000', $request->reference_price);
        $this->assertSame('buy 80 mithqal (400 g) Gold 18K, pay in IQD.', AuditLog::query()->latest('id')->value('details'));
        $this->get(route('client.trade-requests.show', $request))->assertSee(['80 mithqal (400 g)', '750,000 IQD / mithqal']);

        $this->asStaff()->get(route('trade-requests.show', $request))
            ->assertSee(['IQD / mithqal', 'data-price-for="5"', 'min="0.001"', 'step="0.001"'], false);
        $this->post(route('trade-requests.price.store', $request), ['bazaar_price' => '730000.001'])->assertSessionHasNoErrors();

        $this->assertSame('146000.0002', $request->refresh()->bazaar_price);
        $this->assertSame(
            'The bazaar price now is 730,000.001 IQD per 1 mithqal (5 g). Total for 80 mithqal (400 g): 58,400,000.08 IQD.',
            ChatMessage::query()->sole()->message_text,
        );
        $this->assertSame(
            'Bazaar price 730,000.001 IQD per 1 mithqal (5 g); total 58,400,000.08 IQD.',
            AuditLog::query()->latest('id')->value('details'),
        );

        ClientBalance::query()->create(['client_id' => $this->client->id, 'asset_id' => $this->asset('IQD')->id, 'amount' => '60000000']);
        $this->asClient()->post(route('client.trade-requests.accept', $request))->assertSessionHasNoErrors();
        $this->asStaff()->post(route('trade-requests.complete', $request))->assertSessionHasNoErrors();

        $this->assertSame('58400000.0800', Transaction::query()->sole()->total_amount);
        $this->assertSame('400.0000', $this->balance('GOLD18K'));
        $this->assertSame('1599999.9200', $this->balance('IQD'));
    }

    public function test_the_request_form_has_the_same_reference_prices_that_a_request_gets(): void
    {
        ExchangeRate::query()->create(['asset_id' => $this->asset('USD')->id, 'price' => '1650', 'price_type' => 'office_buy', 'fetched_at' => now()]);
        ExchangeRate::query()->create(['asset_id' => $this->asset('USD')->id, 'price' => '1750', 'price_type' => 'office_sell', 'fetched_at' => now()]);

        $prices = $this->asClient()->get(route('client.trade-requests.create'))
            ->assertSee('You will pay about')->viewData('referencePrices');

        $this->assertEquals(['buy' => '1750', 'sell' => '1650'], $prices[$this->asset('USD')->id][$this->asset('IQD')->id]);
        $this->assertArrayNotHasKey($this->asset('IQD')->id, $prices);
        $this->assertNull($prices[$this->asset('GOLD21K')->id][$this->asset('IQD')->id]['buy']);

        foreach ([['GOLD18K', 'IQD'], ['GOLD18K', 'USD'], ['SILVER999', 'IQD'], ['USD', 'IQD']] as [$asset, $counter]) {
            foreach (['buy', 'sell'] as $type) {
                $this->post(route('client.trade-requests.store'), $this->trade([
                    'trade_type' => $type, 'asset_id' => $this->asset($asset)->id, 'counter_asset_id' => $this->asset($counter)->id,
                ]))->assertSessionHasNoErrors();
                $this->assertSame(0, bccomp(TradeRequest::query()->latest('id')->value('reference_price'), $prices[$this->asset($asset)->id][$this->asset($counter)->id][$type], 4));
            }
        }
    }

    public function test_the_max_button_gets_only_the_balances_of_this_client_and_is_not_on_the_walk_in_form(): void
    {
        $other = Client::factory()->create(['created_by' => $this->staff->id]);
        ClientBalance::query()->create(['client_id' => $this->client->id, 'asset_id' => $this->asset('GOLD18K')->id, 'amount' => '400']);
        ClientBalance::query()->create(['client_id' => $other->id, 'asset_id' => $this->asset('IQD')->id, 'amount' => '777']);

        $balances = $this->asClient()->get(route('client.trade-requests.create'))->assertSee('data-max=', false)->viewData('balances');

        $this->assertSame(['amount' => '400.0000', 'text' => '80 mithqal (400 g)'], $balances[$this->asset('GOLD18K')->id]);
        $this->assertSame(['amount' => '0', 'text' => '0 IQD'], $balances[$this->asset('IQD')->id]);
        $this->asStaff()->get(route('transactions.walk-in.create'))->assertDontSee('data-max=', false);
    }

    public function test_grams_can_still_be_chosen_and_are_used_when_no_unit_is_sent(): void
    {
        foreach ([['quantity_unit' => 'gram'], []] as $unit) {
            $this->asClient()->post(route('client.trade-requests.store'), $this->trade(['quantity' => '12.5', ...$unit]))
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(['12.5000', '12.5000'], TradeRequest::query()->pluck('quantity')->all());
    }

    /** @param array<string, mixed> $changes */
    #[DataProvider('wrongQuantities')]
    public function test_a_wrong_unit_or_quantity_is_refused(string $code, array $changes, string $error): void
    {
        $this->asClient()->from(route('client.trade-requests.create'))
            ->post(route('client.trade-requests.store'), $this->trade(['asset_id' => $this->asset($code)->id, ...$changes]))
            ->assertSessionHasErrors($error);
        $this->assertDatabaseCount('trade_requests', 0);
    }

    public static function wrongQuantities(): array
    {
        return [
            'mithqal of dollars' => ['USD', ['quantity_unit' => 'mithqal'], 'quantity_unit'],
            'mithqal of silver' => ['SILVER999', ['quantity_unit' => 'mithqal'], 'quantity_unit'],
            'unknown unit' => ['GOLD18K', ['quantity_unit' => 'ounce'], 'quantity_unit'],
            'unit as a list' => ['GOLD18K', ['quantity_unit' => ['mithqal']], 'quantity_unit'],
            'more than 1,000,000 grams' => ['GOLD18K', ['quantity_unit' => 'mithqal', 'quantity' => '200000.0001'], 'quantity'],
            'too many decimals' => ['GOLD18K', ['quantity_unit' => 'mithqal', 'quantity' => '1.00001'], 'quantity'],
            'asset as a list' => ['GOLD18K', ['asset_id' => [1]], 'asset_id'],
        ];
    }

    public function test_the_largest_quantity_is_the_same_weight_in_both_units(): void
    {
        $this->asClient()->post(route('client.trade-requests.store'), $this->trade(['quantity' => '200000', 'quantity_unit' => 'mithqal']))
            ->assertSessionHasNoErrors();
        $this->assertSame('1000000.0000', TradeRequest::query()->sole()->quantity);
    }

    public function test_a_price_per_mithqal_that_cannot_be_saved_exactly_is_refused(): void
    {
        $this->asClient()->post(route('client.trade-requests.store'), $this->trade(['quantity' => '1', 'quantity_unit' => 'mithqal']));
        $request = TradeRequest::query()->sole();

        $this->asStaff()->post(route('trade-requests.price.store', $request), ['bazaar_price' => '730000.0001'])
            ->assertSessionHasErrors('bazaar_price');
        $this->assertNull($request->refresh()->bazaar_price);
    }

    public function test_a_walk_in_trade_uses_the_chosen_unit_for_the_quantity_and_the_price(): void
    {
        foreach ([['mithqal', '80', '730000'], ['gram', '400', '146000']] as [$unit, $quantity, $price]) {
            $confirm = $this->asStaff()->post(route('transactions.walk-in.preview'), $this->trade([
                'quantity' => $quantity, 'quantity_unit' => $unit, 'agreed_price' => $price,
            ]))->assertSessionHasNoErrors()->headers->get('Location');

            $this->get($confirm)->assertSee(['80 mithqal (400 g)', '730,000 IQD / mithqal', '58,400,000 IQD']);

            // "Change details" shows the numbers and the unit as they were typed.
            $this->get(route('transactions.walk-in.create', ['draft' => basename($confirm)]))
                ->assertSee('value="'.$quantity.'"', false)
                ->assertSee('value="'.$price.'"', false)
                ->assertSeeHtmlInOrder(['value="'.$unit.'"', 'checked']);

            $this->post($confirm)->assertSessionHasNoErrors();
            $transaction = Transaction::query()->latest('id')->first();
            $this->assertSame(['400.0000', '146000.0000', '58400000.0000'], [$transaction->quantity, $transaction->agreed_price, $transaction->total_amount]);
        }
    }

    public function test_staff_add_gold_to_a_balance_in_mithqal(): void
    {
        $this->asStaff()->post(route('clients.balances.store', $this->client), [
            'asset_id' => $this->asset('GOLD18K')->id, 'amount' => '80', 'quantity_unit' => 'mithqal',
        ])->assertSessionHasNoErrors();
        $this->assertSame('400.0000', $this->balance('GOLD18K'));
        $this->assertSame('Added 80 mithqal (400 g) GOLD18K to '.$this->client->full_name.'.', AuditLog::query()->latest('id')->value('details'));

        $this->post(route('clients.balances.store', $this->client), [
            'asset_id' => $this->asset('IQD')->id, 'amount' => '80', 'quantity_unit' => 'mithqal',
        ])->assertSessionHasErrors('quantity_unit');
        $this->assertNull($this->balance('IQD'));
    }

    public function test_numbers_that_the_rules_accept_never_break_the_conversion(): void
    {
        foreach (['+2' => '10.0000', '.5' => '2.5000', '3.' => '15.0000'] as $typed => $grams) {
            $response = $this->asClient()->post(route('client.trade-requests.store'), $this->trade(['quantity' => (string) $typed, 'quantity_unit' => 'mithqal']));
            $response->assertRedirect();

            if (! session()->has('errors')) {
                $this->assertSame($grams, TradeRequest::query()->latest('id')->value('quantity'));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function trade(array $changes = []): array
    {
        return [
            'trade_type' => 'buy',
            'asset_id' => $this->asset('GOLD18K')->id,
            'counter_asset_id' => $this->asset('IQD')->id,
            'quantity' => '10',
            ...$changes,
        ];
    }

    private function asset(string $code): Asset
    {
        return Asset::query()->where('code', $code)->sole();
    }

    private function balance(string $code): ?string
    {
        return ClientBalance::query()->where('client_id', $this->client->id)->where('asset_id', $this->asset($code)->id)->first()?->amount;
    }

    private function asClient(): static
    {
        Auth::guard('web')->logout();

        return $this->actingAs($this->client, 'client');
    }

    private function asStaff(): static
    {
        Auth::guard('client')->logout();

        return $this->actingAs($this->staff, 'web');
    }
}
