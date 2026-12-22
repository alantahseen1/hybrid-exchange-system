<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\ClientDecision;
use App\Enums\EntityType;
use App\Enums\TradeRequestStatus;
use App\Enums\TradeType;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\ClientBalance;
use App\Models\Role;
use App\Models\TradeRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TransactionRecorder;
use Database\Seeders\AssetSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class TransactionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, AssetSeeder::class]);
    }

    public function test_buy_updates_both_balances_and_creates_a_missing_incoming_row(): void
    {
        $staff = $this->createStaff();
        $client = Client::factory()->create();
        $this->setBalance($client, 'IQD', '1000.0000');
        $request = $this->createRequest($client, ['quantity' => '1.2345', 'bazaar_price' => '10.1111']);

        $this->actingAs($staff, 'web')
            ->get(route('trade-requests.show', $request))
            ->assertOk()
            ->assertSee('Complete trade')
            ->assertSee('Current client balance')
            ->assertSee('1,000 IQD');

        $response = $this->post(route('trade-requests.complete', $request));

        // 1.2345 x 10.1111 = 12.48215295, rounded to 12.4822.
        $transaction = Transaction::query()->sole();
        $response->assertRedirect(route('transactions.show', $transaction));
        $this->assertSame('987.5178', $this->balance($client, 'IQD'));
        $this->assertSame('1.2345', $this->balance($client, 'GOLD21K'));
        $this->assertSame($request->id, $transaction->trade_request_id);
        $this->assertSame($client->id, $transaction->client_id);
        $this->assertSame(TradeType::Buy, $transaction->trade_type);
        $this->assertSame('1.2345', $transaction->quantity);
        $this->assertSame('10.1111', $transaction->agreed_price);
        $this->assertSame('12.4822', $transaction->total_amount);
        $this->assertSame($staff->id, $transaction->executed_by);
        $this->assertSame(TradeRequestStatus::Completed, $request->refresh()->status);

        $audit = AuditLog::query()->sole();
        $this->assertSame(AuditAction::Completed, $audit->action);
        $this->assertSame(EntityType::Transaction, $audit->entity_type);
        $this->assertSame($transaction->id, $audit->entity_id);
        $this->assertSame($staff->id, $audit->actor_id);
        $this->assertSame(
            'Request #'.$request->id.': buy 0.2469 mithqal (1.2345 g) (Gold 21K) at 50.5555 IQD / mithqal; total 12.4822 IQD.',
            $audit->details,
        );

        $this->get(route('trade-requests.show', $request))
            ->assertOk()
            ->assertDontSee('Complete trade')
            ->assertSee(route('transactions.show', $transaction));
    }

    public function test_sell_updates_both_existing_balances_and_can_use_the_whole_balance(): void
    {
        $client = Client::factory()->create();
        $this->setBalance($client, 'GOLD21K', '10.5000');
        $this->setBalance($client, 'IQD', '0.2500');
        $request = $this->createRequest($client, [
            'trade_type' => TradeType::Sell,
            'quantity' => '10.5000',
            'bazaar_price' => '100.5000',
        ]);

        $this->actingAs($this->createStaff('Office Owner'), 'web')
            ->post(route('trade-requests.complete', $request))
            ->assertSessionHasNoErrors();

        $this->assertSame('0.0000', $this->balance($client, 'GOLD21K'));
        $this->assertSame('1055.5000', $this->balance($client, 'IQD'));
        $this->assertSame('1055.2500', Transaction::query()->sole()->total_amount);
    }

    public function test_low_and_missing_outgoing_balances_are_refused(): void
    {
        $client = Client::factory()->create();
        $request = $this->createRequest($client);

        $this->actingAs($this->createStaff(), 'web')
            ->post(route('trade-requests.complete', $request))
            ->assertSessionHasErrors([
                'balance' => 'The client does not have enough Iraqi Dinar. Required: 14,550 IQD. Available: 0 IQD.',
            ]);
        $this->assertSame(0, ClientBalance::query()->count());

        $this->setBalance($client, 'IQD', '14549.9999');
        $this->post(route('trade-requests.complete', $request))
            ->assertSessionHasErrors([
                'balance' => 'The client does not have enough Iraqi Dinar. Required: 14,550 IQD. Available: 14,549.9999 IQD.',
            ]);

        $this->assertSame('14549.9999', $this->balance($client, 'IQD'));
        $this->assertNull($this->balance($client, 'GOLD21K'));
        $this->assertNothingRecorded($request, TradeRequestStatus::Accepted);
    }

    public function test_inactive_client_is_refused(): void
    {
        $client = Client::factory()->create(['status' => 'inactive']);
        $this->setBalance($client, 'IQD', '20000.0000');
        $request = $this->createRequest($client);

        $this->actingAs($this->createStaff(), 'web')
            ->post(route('trade-requests.complete', $request))
            ->assertSessionHasErrors('status');

        $this->assertSame('20000.0000', $this->balance($client, 'IQD'));
        $this->assertNothingRecorded($request, TradeRequestStatus::Accepted);
    }

    #[DataProvider('notAcceptedStatuses')]
    public function test_every_status_except_accepted_is_refused(TradeRequestStatus $status): void
    {
        $client = Client::factory()->create();
        $this->setBalance($client, 'IQD', '20000.0000');
        $request = $this->createRequest($client, ['status' => $status]);

        $this->actingAs($this->createStaff(), 'web')
            ->get(route('trade-requests.show', $request))
            ->assertOk()
            ->assertDontSee('Complete trade');
        $this->post(route('trade-requests.complete', $request))->assertSessionHasErrors('status');

        $this->assertSame('20000.0000', $this->balance($client, 'IQD'));
        $this->assertNothingRecorded($request, $status);
    }

    public static function notAcceptedStatuses(): array
    {
        $statuses = array_filter(
            TradeRequestStatus::cases(),
            static fn (TradeRequestStatus $status): bool => $status !== TradeRequestStatus::Accepted,
        );

        return array_combine(
            array_map(static fn (TradeRequestStatus $status): string => $status->value, $statuses),
            array_map(static fn (TradeRequestStatus $status): array => [$status], $statuses),
        );
    }

    public function test_completing_twice_changes_the_balances_once(): void
    {
        $staff = $this->createStaff();
        $client = Client::factory()->create();
        $this->setBalance($client, 'IQD', '50000.0000');
        $request = $this->createRequest($client);
        $staleRequest = TradeRequest::query()->findOrFail($request->id);

        $this->actingAs($staff, 'web')
            ->post(route('trade-requests.complete', $request))
            ->assertSessionHasNoErrors();
        $this->post(route('trade-requests.complete', $request))->assertSessionHasErrors('status');

        // A copy that was loaded before the first completion still says "accepted".
        $this->assertSame(TradeRequestStatus::Accepted, $staleRequest->status);
        try {
            app(TransactionRecorder::class)->complete($staleRequest, $staff);
            $this->fail('The second completion was not refused.');
        } catch (ValidationException) {
            // Expected.
        }

        $this->assertSame(1, Transaction::query()->count());
        $this->assertSame(1, AuditLog::query()->count());
        $this->assertSame('35450.0000', $this->balance($client, 'IQD'));
        $this->assertSame('10.0000', $this->balance($client, 'GOLD21K'));
    }

    public function test_everything_is_rolled_back_when_the_last_step_fails(): void
    {
        $client = Client::factory()->create();
        $this->setBalance($client, 'IQD', '20000.0000');
        $request = $this->createRequest($client);
        $this->mock(AuditLogger::class)
            ->shouldReceive('log')
            ->once()
            ->andThrow(new RuntimeException('Audit failed.'));

        $this->actingAs($this->createStaff(), 'web')
            ->post(route('trade-requests.complete', $request))
            ->assertInternalServerError();

        $this->assertSame('20000.0000', $this->balance($client, 'IQD'));
        $this->assertNull($this->balance($client, 'GOLD21K'));
        $this->assertNothingRecorded($request, TradeRequestStatus::Accepted);
    }

    public function test_price_and_total_from_the_browser_are_ignored(): void
    {
        $client = Client::factory()->create();
        $this->setBalance($client, 'IQD', '20000.0000');
        $request = $this->createRequest($client);

        $this->actingAs($this->createStaff(), 'web')
            ->post(route('trade-requests.complete', $request), [
                'bazaar_price' => '1',
                'agreed_price' => '1',
                'total_amount' => '1',
                'quantity' => '999',
            ])
            ->assertSessionHasNoErrors();

        $transaction = Transaction::query()->sole();
        $this->assertSame('1455.0000', $transaction->agreed_price);
        $this->assertSame('14550.0000', $transaction->total_amount);
        $this->assertSame('10.0000', $transaction->quantity);
        $this->assertSame('5450.0000', $this->balance($client, 'IQD'));
    }

    public function test_walk_in_trade_is_confirmed_and_saved_once(): void
    {
        $staff = $this->createStaff();
        $client = Client::factory()->create();
        $this->setBalance($client, 'USD', '100.0000');

        $confirmUrl = $this->actingAs($staff, 'web')->previewWalkIn([
            'total_amount' => '1',
            'client_id' => $client->id,
        ])->assertSessionHasNoErrors()->headers->get('Location');

        $this->assertSame(0, Transaction::query()->count());
        $this->get($confirmUrl)->assertOk()->assertSee('145,550.5 IQD');

        $saved = $this->post($confirmUrl, ['agreed_price' => '1', 'total_amount' => '1']);
        $transaction = Transaction::query()->sole();
        $saved->assertRedirect(route('transactions.show', $transaction));

        $this->post($confirmUrl)->assertRedirect(route('transactions.show', $transaction));
        $this->get($confirmUrl)->assertRedirect(route('transactions.show', $transaction));

        $this->assertSame(1, Transaction::query()->count());
        $this->assertNull($transaction->client_id);
        $this->assertNull($transaction->trade_request_id);
        $this->assertSame('1455.5050', $transaction->agreed_price);
        $this->assertSame('145550.5000', $transaction->total_amount);
        $this->assertSame($staff->id, $transaction->executed_by);
        $this->assertSame(1, ClientBalance::query()->count());
        $this->assertSame('100.0000', $this->balance($client, 'USD'));

        $audit = AuditLog::query()->sole();
        $this->assertSame(AuditAction::WalkInTradeRecorded, $audit->action);
        $this->assertSame(EntityType::Transaction, $audit->entity_type);
        $this->assertSame($transaction->id, $audit->entity_id);

        $this->get(route('transactions.show', $transaction))->assertOk()->assertSee('Walk-in');
    }

    public function test_a_walk_in_submit_that_overlaps_another_one_is_not_saved_again(): void
    {
        $staff = $this->createStaff();
        $confirmUrl = $this->actingAs($staff, 'web')->previewWalkIn()->headers->get('Location');
        $overlapping = null;

        // Send the second submit while the first one is still being saved.
        Transaction::creating(function () use ($confirmUrl, &$overlapping): void {
            if ($overlapping === null) {
                $overlapping = false;
                $overlapping = $this->post($confirmUrl);
            }
        });

        $this->post($confirmUrl);

        $this->assertInstanceOf(TestResponse::class, $overlapping);
        $overlapping->assertRedirect(route('transactions.index'));
        $this->assertSame(1, Transaction::query()->count());
        $this->assertSame(1, AuditLog::query()->count());
    }

    public function test_a_failed_walk_in_save_is_rolled_back_and_can_be_sent_again(): void
    {
        $confirmUrl = $this->actingAs($this->createStaff(), 'web')->previewWalkIn()->headers->get('Location');
        $this->mock(AuditLogger::class)->shouldReceive('log')->andThrow(new RuntimeException('Audit failed.'));

        $this->post($confirmUrl)->assertInternalServerError();
        $this->assertSame(0, Transaction::query()->count());

        $this->app->forgetInstance(AuditLogger::class);
        // Routes keep their controller instance, so it must be built again without the mock.
        Route::getRoutes()->getByName('transactions.walk-in.store')->flushController();
        $this->post($confirmUrl)->assertSessionHasNoErrors();
        $this->assertSame(1, Transaction::query()->count());
    }

    public function test_walk_in_validation_and_unknown_confirmation(): void
    {
        $this->actingAs($this->createStaff(), 'web')
            ->get(route('transactions.walk-in.create'))
            ->assertOk();

        $invalid = [
            'trade_type' => ['trade_type' => 'gift'],
            'asset_id' => ['asset_id' => $this->asset('IQD')->id, 'counter_asset_id' => $this->asset('USD')->id],
            'counter_asset_id' => ['counter_asset_id' => $this->asset('GOLD21K')->id],
            'quantity' => ['quantity' => '1000000.0001'],
            'agreed_price' => ['agreed_price' => '1.00001'],
            // 0.0001 x 0.0001 is zero after rounding.
            'total' => ['quantity' => '0.0001', 'agreed_price' => '0.0001'],
        ];
        foreach ($invalid as $field => $data) {
            $this->previewWalkIn($data)->assertSessionHasErrors($field);
        }
        $this->previewWalkIn(['counter_asset_id' => $this->asset('USD')->id])->assertSessionHasErrors('asset_id');

        $this->post(route('transactions.walk-in.store', '7b0f4f8e-52a4-4a55-9d0c-0a4b2f1f6a11'))
            ->assertRedirect(route('transactions.walk-in.create'))
            ->assertSessionHasErrors('draft');
        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_staff_list_is_newest_first_with_search_filters_and_pagination(): void
    {
        $staff = $this->createStaff();
        $azad = Client::factory()->create(['full_name' => 'Azad Test']);
        $narin = Client::factory()->create(['full_name' => 'Narin Test']);
        $old = $this->createTransaction($staff, $azad, ['created_at' => '2026-01-10 20:59:59']);
        $middle = $this->createTransaction($staff, $narin, ['created_at' => '2026-01-10 21:00:00', 'trade_type' => TradeType::Sell]);
        $new = $this->createTransaction($staff, null, ['created_at' => '2026-01-12 12:00:00']);

        $this->actingAs($staff, 'web');
        $this->assertListed([], [$new, $middle, $old]);
        $this->assertListed(['search' => 'Azad'], [$old]);
        $this->assertListed(['customer' => 'client'], [$middle, $old]);
        $this->assertListed(['customer' => 'walk_in'], [$new]);
        $this->assertListed(['trade_type' => 'sell'], [$middle]);
        $this->assertListed(['date_from' => '2026-01-11'], [$new, $middle]);
        $this->assertListed(['date_to' => '2026-01-10'], [$old]);
        $this->assertListed(['date_from' => '2026-01-11', 'date_to' => '2026-01-11'], [$middle]);
        $this->get(route('transactions.index', ['date_from' => '2026-01-12', 'date_to' => '2026-01-11']))
            ->assertSessionHasErrors('date_to');

        for ($i = 0; $i < 13; $i++) {
            $this->createTransaction($staff, null);
        }
        $this->get(route('transactions.index'))->assertViewHas('transactions', fn ($page): bool => $page->count() === 15 && $page->total() === 16);
        $this->get(route('transactions.index', ['page' => 2]))->assertViewHas('transactions', fn ($page): bool => $page->modelKeys() === [$old->id]);
    }

    public function test_staff_client_page_shows_only_that_clients_transactions(): void
    {
        $staff = $this->createStaff();
        $client = Client::factory()->create();
        $own = $this->createTransaction($staff, $client);
        $this->createTransaction($staff, Client::factory()->create());
        $this->createTransaction($staff, null);

        $this->actingAs($staff, 'web')
            ->get(route('clients.show', $client))
            ->assertOk()
            ->assertSee('Transaction history')
            ->assertViewHas('transactions', fn ($page): bool => $page->modelKeys() === [$own->id]);
    }

    public function test_client_sees_only_their_own_balances_and_transactions(): void
    {
        $staff = $this->createStaff();
        $client = Client::factory()->create();
        $other = Client::factory()->create();
        $this->setBalance($client, 'USD', '1234.5000');
        $this->setBalance($other, 'USD', '98765.0000');
        $own = $this->createTransaction($staff, $client);
        $foreign = $this->createTransaction($staff, $other);
        $walkIn = $this->createTransaction($staff, null);

        $this->actingAs($client, 'client')
            ->get(route('client.transactions.index'))
            ->assertOk()
            ->assertSee('1,234.5')
            ->assertDontSee('98,765')
            ->assertViewHas('transactions', fn ($page): bool => $page->modelKeys() === [$own->id]);
        $this->get(route('client.transactions.show', $own))->assertOk();
        $this->get(route('client.transactions.show', $foreign))->assertNotFound();
        $this->get(route('client.transactions.show', $walkIn))->assertNotFound();
    }

    public function test_balances_are_readable_on_staff_and_client_pages(): void
    {
        $client = Client::factory()->create();
        $this->actingAs($client, 'client')
            ->get(route('client.transactions.index'))
            ->assertSee('No balances recorded.');

        $this->setBalance($client, 'IQD', '1500000.0000');
        $this->setBalance($client, 'USD', '1250.5000');
        $this->setBalance($client, 'GOLD21K', '10.0000');
        $expected = ['Iraqi Dinar', '1,500,000 IQD', 'US Dollar', '1,250.5 USD', 'Gold 21K', '2 mithqal (10 g)'];

        $page = $this->get(route('client.transactions.index'))->assertOk();
        Auth::guard('client')->logout();
        $staffPage = $this->actingAs($this->createStaff(), 'web')->get(route('clients.show', $client))->assertOk();
        foreach ($expected as $text) {
            $page->assertSeeText($text);
            $staffPage->assertSeeText($text);
        }
        $page->assertDontSeeText('.0000');
        $staffPage->assertDontSeeText('.0000');
    }

    public function test_a_total_that_does_not_fit_in_the_database_is_refused(): void
    {
        $this->expectException(ValidationException::class);

        app(TransactionRecorder::class)->total('1000000000', '1000000000');
    }

    public function test_trade_forms_offer_the_dinar_only_as_payment_and_have_the_exchange_buttons(): void
    {
        $usd = $this->asset('USD')->id;
        $iqd = $this->asset('IQD')->id;
        $this->actingAs(Client::factory()->create(), 'client');
        $clientForm = $this->get(route('client.trade-requests.create'));
        Auth::guard('client')->logout();
        $staffForm = $this->actingAs($this->createStaff(), 'web')->get(route('transactions.walk-in.create'));

        foreach ([$clientForm, $staffForm] as $form) {
            $form->assertOk()->assertSee('max="1000000"', false);
            foreach (['sell', 'buy'] as $tradeType) {
                $form->assertSee('data-exchange="'.$tradeType.'" data-asset="'.$usd.'" data-counter-asset="'.$iqd.'"', false);
            }
            // Only the counter asset list has the dinar.
            $this->assertSame(1, substr_count($form->getContent(), 'Iraqi Dinar (IQD)'));
            $this->assertSame(2, substr_count($form->getContent(), 'US Dollar (USD)'));
        }
    }

    public function test_guests_and_the_wrong_guard_cannot_open_the_pages(): void
    {
        $staff = $this->createStaff();
        $client = Client::factory()->create();
        $this->setBalance($client, 'IQD', '20000.0000');
        $request = $this->createRequest($client);
        $transaction = $this->createTransaction($staff, $client);
        $token = '7b0f4f8e-52a4-4a55-9d0c-0a4b2f1f6a11';
        $staffRoutes = [
            ['get', route('transactions.index')],
            ['get', route('transactions.show', $transaction)],
            ['get', route('transactions.walk-in.create')],
            ['post', route('transactions.walk-in.preview')],
            ['get', route('transactions.walk-in.confirm', $token)],
            ['post', route('transactions.walk-in.store', $token)],
            ['post', route('trade-requests.complete', $request)],
        ];

        foreach ($staffRoutes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect(route('login'));
        }
        $this->get(route('client.transactions.index'))->assertRedirect(route('client.login'));

        $this->actingAs($client, 'client');
        foreach ($staffRoutes as [$method, $url]) {
            $this->{$method}($url)->assertRedirect(route('client.dashboard'));
        }

        Auth::guard('client')->logout();
        $this->actingAs($staff, 'web')
            ->get(route('client.transactions.index'))
            ->assertRedirect(route('dashboard'));

        $this->assertSame(TradeRequestStatus::Accepted, $request->refresh()->status);
        $this->assertSame(1, Transaction::query()->count());
    }

    public function test_transactions_have_no_edit_or_delete_routes(): void
    {
        foreach (Route::getRoutes() as $route) {
            if (str_contains($route->uri(), 'transactions')) {
                $this->assertSame([], array_intersect($route->methods(), ['PUT', 'PATCH', 'DELETE']), $route->uri());
            }
        }
    }

    private function assertListed(array $filters, array $expected): void
    {
        $ids = array_map(static fn (Transaction $transaction): int => $transaction->id, $expected);

        $this->get(route('transactions.index', $filters))
            ->assertOk()
            ->assertViewHas('transactions', fn ($page): bool => $page->modelKeys() === $ids);
    }

    private function assertNothingRecorded(TradeRequest $request, TradeRequestStatus $status): void
    {
        $this->assertSame($status, $request->refresh()->status);
        $this->assertSame(0, Transaction::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    private function previewWalkIn(array $data = []): TestResponse
    {
        return $this->post(route('transactions.walk-in.preview'), [
            'trade_type' => 'buy',
            'asset_id' => $this->asset('USD')->id,
            'counter_asset_id' => $this->asset('IQD')->id,
            'quantity' => '100',
            'agreed_price' => '1455.505',
            ...$data,
        ]);
    }

    private function createRequest(Client $client, array $attributes = []): TradeRequest
    {
        return TradeRequest::query()->create([
            'client_id' => $client->id,
            'trade_type' => TradeType::Buy,
            'asset_id' => $this->asset('GOLD21K')->id,
            'counter_asset_id' => $this->asset('IQD')->id,
            'quantity' => '10.0000',
            'reference_price' => '2100.0000',
            'bazaar_price' => '1455.0000',
            'client_decision' => ClientDecision::Accepted,
            'status' => TradeRequestStatus::Accepted,
            ...$attributes,
        ]);
    }

    private function createTransaction(User $staff, ?Client $client, array $attributes = []): Transaction
    {
        return Transaction::query()->create([
            'client_id' => $client?->id,
            'trade_type' => TradeType::Buy,
            'asset_id' => $this->asset('USD')->id,
            'counter_asset_id' => $this->asset('IQD')->id,
            'quantity' => '1.0000',
            'agreed_price' => '1455.0000',
            'total_amount' => '1455.0000',
            'executed_by' => $staff->id,
            ...$attributes,
        ]);
    }

    private function asset(string $code): Asset
    {
        return Asset::query()->where('code', $code)->firstOrFail();
    }

    private function setBalance(Client $client, string $code, string $amount): void
    {
        ClientBalance::query()->create([
            'client_id' => $client->id,
            'asset_id' => $this->asset($code)->id,
            'amount' => $amount,
        ]);
    }

    private function balance(Client $client, string $code): ?string
    {
        return ClientBalance::query()
            ->where('client_id', $client->id)
            ->where('asset_id', $this->asset($code)->id)
            ->first()
            ?->amount;
    }

    private function createStaff(string $roleName = 'Employee'): User
    {
        $role = Role::query()->where('name', $roleName)->firstOrFail();

        return User::factory()->create(['role_id' => $role->id]);
    }
}
