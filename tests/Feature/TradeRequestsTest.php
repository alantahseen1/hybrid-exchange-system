<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\ClientDecision;
use App\Enums\ClientStatus;
use App\Enums\EntityType;
use App\Enums\TradeRequestStatus;
use App\Enums\TradeType;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\ExchangeRate;
use App\Models\Role;
use App\Models\TradeRequest;
use App\Models\User;
use Database\Seeders\AssetSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class TradeRequestsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            AssetSeeder::class,
        ]);
    }

    public function test_client_can_create_buy_and_sell_requests_with_reference_prices_and_audit(): void
    {
        $client = Client::factory()->create();
        $gold = Asset::query()->where('code', 'GOLD21K')->firstOrFail();
        $usd = Asset::query()->where('code', 'USD')->firstOrFail();
        $iqd = Asset::query()->where('code', 'IQD')->firstOrFail();
        $this->savePrice($gold, '2100.0000');
        $this->savePrice($usd, '1500.0000');

        $this->actingAs($client, 'client')
            ->get(route('client.trade-requests.create'))
            ->assertOk()
            ->assertSee('The final price will be confirmed with you by the office after it checks the local bazaar price.')
            ->assertSee('Reference prices');

        $this->post(route('client.trade-requests.store'), [
            'trade_type' => 'buy',
            'asset_id' => $gold->id,
            'counter_asset_id' => $iqd->id,
            'quantity' => '10',
        ])->assertRedirect();

        $buy = TradeRequest::query()->where('trade_type', TradeType::Buy)->firstOrFail();
        $this->assertSame($client->id, $buy->client_id);
        $this->assertSame('2100.0000', $buy->reference_price);
        $this->assertSame(TradeRequestStatus::New, $buy->status);
        $this->assertSame(ClientDecision::Pending, $buy->client_decision);
        $this->assertNull($buy->bazaar_price);
        $this->assertNull($buy->price_entered_by);
        $this->assertNull($buy->price_sent_at);
        $this->assertNull($buy->decision_at);

        $this->post(route('client.trade-requests.store'), [
            'trade_type' => 'sell',
            'asset_id' => $gold->id,
            'counter_asset_id' => $usd->id,
            'quantity' => '5',
        ])->assertRedirect();

        $sell = TradeRequest::query()->where('trade_type', TradeType::Sell)->firstOrFail();
        $this->assertSame('1.4000', $sell->reference_price);

        $auditLog = AuditLog::query()->where('action', AuditAction::RequestSent)->firstOrFail();
        $this->assertSame($client->id, $auditLog->actor_id);
        $this->assertSame(EntityType::TradeRequest, $auditLog->entity_type);
        $this->assertSame($buy->id, $auditLog->entity_id);
        $this->assertStringContainsString('buy 10 Gold 21K, pay in IQD', $auditLog->details);
    }

    public function test_client_request_validation_rejects_invalid_assets_quantities_and_missing_prices(): void
    {
        $client = Client::factory()->create();
        $gold = Asset::query()->where('code', 'GOLD21K')->firstOrFail();
        $usd = Asset::query()->where('code', 'USD')->firstOrFail();
        $iqd = Asset::query()->where('code', 'IQD')->firstOrFail();

        $this->actingAs($client, 'client');

        foreach (['0', '-1'] as $quantity) {
            $this->from(route('client.trade-requests.create'))
                ->post(route('client.trade-requests.store'), [
                    'trade_type' => 'buy',
                    'asset_id' => $gold->id,
                    'counter_asset_id' => $iqd->id,
                    'quantity' => $quantity,
                ])
                ->assertSessionHasErrors('quantity');

        }

        $this->from(route('client.trade-requests.create'))
            ->post(route('client.trade-requests.store'), [
                'trade_type' => 'buy',
                'asset_id' => $iqd->id,
                'counter_asset_id' => $iqd->id,
                'quantity' => '10',
            ])
            ->assertSessionHasErrors('asset_id');

        $this->from(route('client.trade-requests.create'))
            ->post(route('client.trade-requests.store'), [
                'trade_type' => 'buy',
                'asset_id' => $usd->id,
                'counter_asset_id' => $gold->id,
                'quantity' => '10',
            ])
            ->assertSessionHasErrors('counter_asset_id');

        $this->from(route('client.trade-requests.create'))
            ->post(route('client.trade-requests.store'), [
                'trade_type' => 'buy',
                'asset_id' => $gold->id,
                'counter_asset_id' => $iqd->id,
                'quantity' => '10',
            ])
            ->assertSessionHasErrors('reference_price');

        $this->assertDatabaseCount('trade_requests', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_quantity_limit_depends_on_the_selected_asset(): void
    {
        $client = Client::factory()->create();
        $gold = Asset::query()->where('code', 'GOLD21K')->firstOrFail();
        $usd = Asset::query()->where('code', 'USD')->firstOrFail();
        $iqd = Asset::query()->where('code', 'IQD')->firstOrFail();
        $this->savePrice($gold, '2100.0000');
        $this->savePrice($usd, '1500.0000');

        $this->actingAs($client, 'client');

        $this->post(route('client.trade-requests.store'), [
            'trade_type' => 'buy',
            'asset_id' => $gold->id,
            'counter_asset_id' => $iqd->id,
            'quantity' => '1000000',
        ])->assertRedirect();

        $this->from(route('client.trade-requests.create'))
            ->post(route('client.trade-requests.store'), [
                'trade_type' => 'buy',
                'asset_id' => $gold->id,
                'counter_asset_id' => $iqd->id,
                'quantity' => '1000000.0001',
            ])
            ->assertSessionHasErrors('quantity');

        $this->post(route('client.trade-requests.store'), [
            'trade_type' => 'buy',
            'asset_id' => $iqd->id,
            'counter_asset_id' => $usd->id,
            'quantity' => '1000000000',
        ])->assertRedirect();

        $this->from(route('client.trade-requests.create'))
            ->post(route('client.trade-requests.store'), [
                'trade_type' => 'buy',
                'asset_id' => $iqd->id,
                'counter_asset_id' => $usd->id,
                'quantity' => '1000000000.0001',
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('trade_requests', 2);
    }

    public function test_inactive_client_cannot_create_a_request(): void
    {
        $client = Client::factory()->create(['status' => ClientStatus::Inactive]);
        $gold = Asset::query()->where('code', 'GOLD21K')->firstOrFail();
        $iqd = Asset::query()->where('code', 'IQD')->firstOrFail();

        $this->actingAs($client, 'client')
            ->post(route('client.trade-requests.store'), [
                'trade_type' => 'buy',
                'asset_id' => $gold->id,
                'counter_asset_id' => $iqd->id,
                'quantity' => '10',
            ])
            ->assertRedirect(route('client.login'));

        $this->assertDatabaseCount('trade_requests', 0);
    }

    public function test_client_sees_only_their_requests_and_cannot_view_another_clients_request(): void
    {
        $client = Client::factory()->create();
        $otherClient = Client::factory()->create();
        $ownRequest = $this->createRequest($client);
        $otherRequest = $this->createRequest($otherClient);

        $this->actingAs($client, 'client')
            ->get(route('client.trade-requests.index'))
            ->assertOk()
            ->assertSeeText('#'.$ownRequest->id)
            ->assertDontSeeText('#'.$otherRequest->id);

        $this->get(route('client.trade-requests.show', $ownRequest))->assertOk();
        $this->get(route('client.trade-requests.show', $otherRequest))->assertNotFound();
    }

    public function test_client_can_cancel_new_or_price_sent_pending_requests_and_audit_is_written(): void
    {
        $client = Client::factory()->create();
        $newRequest = $this->createRequest($client, ['status' => TradeRequestStatus::New]);
        $priceSentRequest = $this->createRequest($client, [
            'status' => TradeRequestStatus::PriceSent,
            'client_decision' => ClientDecision::Pending,
        ]);
        $acceptedRequest = $this->createRequest($client, [
            'status' => TradeRequestStatus::Accepted,
            'client_decision' => ClientDecision::Accepted,
        ]);
        $completedRequest = $this->createRequest($client, [
            'status' => TradeRequestStatus::Completed,
            'client_decision' => ClientDecision::Accepted,
        ]);

        $this->actingAs($client, 'client');

        $this->post(route('client.trade-requests.cancel', $newRequest))
            ->assertRedirect(route('client.trade-requests.show', $newRequest));
        $this->post(route('client.trade-requests.cancel', $priceSentRequest))
            ->assertRedirect(route('client.trade-requests.show', $priceSentRequest));

        $this->assertSame(TradeRequestStatus::Cancelled, $newRequest->refresh()->status);
        $this->assertSame(TradeRequestStatus::Cancelled, $priceSentRequest->refresh()->status);

        foreach ([$acceptedRequest, $completedRequest] as $request) {
            $this->from(route('client.trade-requests.show', $request))
                ->post(route('client.trade-requests.cancel', $request))
                ->assertSessionHasErrors('status');
        }

        $this->assertSame(TradeRequestStatus::Accepted, $acceptedRequest->refresh()->status);
        $this->assertSame(TradeRequestStatus::Completed, $completedRequest->refresh()->status);
        $this->assertSame(2, AuditLog::query()->where('action', AuditAction::Cancelled)->count());
    }

    public function test_staff_can_list_filter_search_and_view_all_requests(): void
    {
        $employee = $this->createStaff('Employee');
        $alpha = Client::factory()->create(['full_name' => 'Alpha Client']);
        $beta = Client::factory()->create(['full_name' => 'Beta Client']);
        $alphaRequest = $this->createRequest($alpha, ['status' => TradeRequestStatus::New]);
        $betaRequest = $this->createRequest($beta, ['status' => TradeRequestStatus::Completed]);

        $this->actingAs($employee, 'web')
            ->get(route('trade-requests.index', [
                'search' => 'Alpha',
                'status' => 'new',
            ]))
            ->assertOk()
            ->assertSeeText('#'.$alphaRequest->id)
            ->assertDontSeeText('#'.$betaRequest->id);

        $this->get(route('trade-requests.show', $alphaRequest))
            ->assertOk()
            ->assertSeeText('Alpha Client')
            ->assertSeeText('Reference price');
    }

    public function test_staff_can_cancel_cancellable_requests_but_not_closed_requests(): void
    {
        $employee = $this->createStaff('Employee');
        $client = Client::factory()->create();
        $cancellable = [
            $this->createRequest($client, ['status' => TradeRequestStatus::New]),
            $this->createRequest($client, ['status' => TradeRequestStatus::PriceSent]),
            $this->createRequest($client, [
                'status' => TradeRequestStatus::Accepted,
                'client_decision' => ClientDecision::Accepted,
            ]),
        ];
        $closed = [
            $this->createRequest($client, [
                'status' => TradeRequestStatus::Completed,
                'client_decision' => ClientDecision::Accepted,
            ]),
            $this->createRequest($client, [
                'status' => TradeRequestStatus::Rejected,
                'client_decision' => ClientDecision::Rejected,
            ]),
            $this->createRequest($client, ['status' => TradeRequestStatus::Cancelled]),
        ];

        $this->actingAs($employee, 'web');

        foreach ($cancellable as $request) {
            $this->post(route('trade-requests.cancel', $request))
                ->assertRedirect(route('trade-requests.show', $request));
            $this->assertSame(TradeRequestStatus::Cancelled, $request->refresh()->status);
        }

        foreach ($closed as $request) {
            $this->from(route('trade-requests.show', $request))
                ->post(route('trade-requests.cancel', $request))
                ->assertSessionHasErrors('status');
            $this->assertSame($request->status, $request->refresh()->status);
        }

        $this->assertSame(3, AuditLog::query()->where('action', AuditAction::Cancelled)->count());
    }

    public function test_guests_and_the_wrong_account_type_cannot_open_trade_request_routes(): void
    {
        $this->get(route('trade-requests.index'))->assertRedirect(route('login'));
        $this->get(route('client.trade-requests.index'))->assertRedirect(route('client.login'));

        $client = Client::factory()->create();
        $this->actingAs($client, 'client')
            ->get(route('trade-requests.index'))
            ->assertRedirect(route('client.dashboard'));

        Auth::guard('client')->logout();

        $staff = $this->createStaff('Employee');
        $this->actingAs($staff, 'web')
            ->get(route('client.trade-requests.index'))
            ->assertRedirect(route('dashboard'));
    }

    private function savePrice(Asset $asset, string $price): void
    {
        ExchangeRate::query()->create([
            'asset_id' => $asset->id,
            'price' => $price,
            'fetched_at' => now(),
        ]);
    }

    private function createRequest(Client $client, array $attributes = []): TradeRequest
    {
        $gold = Asset::query()->where('code', 'GOLD21K')->firstOrFail();
        $iqd = Asset::query()->where('code', 'IQD')->firstOrFail();

        return TradeRequest::query()->create([
            'client_id' => $client->id,
            'trade_type' => TradeType::Buy,
            'asset_id' => $gold->id,
            'counter_asset_id' => $iqd->id,
            'quantity' => '10.0000',
            'reference_price' => '2100.0000',
            'client_decision' => ClientDecision::Pending,
            'status' => TradeRequestStatus::New,
            ...$attributes,
        ]);
    }

    private function createStaff(string $roleName): User
    {
        $role = Role::query()->where('name', $roleName)->firstOrFail();

        return User::factory()->create(['role_id' => $role->id]);
    }
}
