<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\ClientDecision;
use App\Enums\TradeRequestStatus;
use App\Enums\TradeType;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\ChatMessage;
use App\Models\Client;
use App\Models\Role;
use App\Models\TradeRequest;
use App\Models\User;
use App\Support\LocalTime;
use Database\Seeders\AssetSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use LogicException;
use Tests\TestCase;

class TradeRequestPhase6Test extends TestCase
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

    public function test_staff_sends_bazaar_price_once_and_creates_price_chat_and_audit(): void
    {
        $staff = $this->createStaff('Employee');
        $client = Client::factory()->create();
        $request = $this->createRequest($client);

        $this->actingAs($staff, 'web')
            ->get(route('trade-requests.show', $request))
            ->assertOk()
            ->assertSee('Send the bazaar price');

        $this->post(route('trade-requests.price.store', $request), [
            'bazaar_price' => '7275.000',
        ])
            ->assertRedirect(route('trade-requests.show', $request));

        $request->refresh();
        $this->assertSame('1455.0000', $request->bazaar_price);
        $this->assertSame($staff->id, $request->price_entered_by);
        $this->assertNotNull($request->price_sent_at);
        $this->assertSame(TradeRequestStatus::PriceSent, $request->status);
        $this->assertSame(ClientDecision::Pending, $request->client_decision);

        $message = ChatMessage::query()->firstOrFail();
        $this->assertTrue($message->is_price_message);
        $this->assertSame(
            'The bazaar price now is 7,275 IQD per 1 mithqal (5 g). Total for 2 mithqal (10 g): 14,550 IQD.',
            $message->message_text,
        );

        $audit = AuditLog::query()->where('action', AuditAction::PriceSent)->firstOrFail();
        $this->assertSame($staff->id, $audit->actor_id);
        $this->assertSame($request->id, $audit->entity_id);
        $this->assertStringContainsString('7,275 IQD', $audit->details);
        $this->assertStringContainsString('14,550 IQD', $audit->details);

        $this->get(route('trade-requests.show', $request))
            ->assertOk()
            ->assertDontSee('Send the bazaar price')
            ->assertSee('14,550');
    }

    public function test_bazaar_price_cannot_be_sent_twice_or_on_a_non_new_request(): void
    {
        $staff = $this->createStaff('Employee');
        $client = Client::factory()->create();
        $request = $this->createRequest($client);
        $accepted = $this->createRequest($client, [
            'status' => TradeRequestStatus::Accepted,
            'client_decision' => ClientDecision::Accepted,
        ]);

        $this->actingAs($staff, 'web');

        $this->post(route('trade-requests.price.store', $request), [
            'bazaar_price' => '7275',
        ])
            ->assertRedirect();

        $this->from(route('trade-requests.show', $request))
            ->post(route('trade-requests.price.store', $request), [
                'bazaar_price' => '1460',
            ])
            ->assertSessionHasErrors('bazaar_price');

        $this->from(route('trade-requests.show', $accepted))
            ->post(route('trade-requests.price.store', $accepted), [
                'bazaar_price' => '1460',
            ])
            ->assertSessionHasErrors('bazaar_price');

        $this->assertSame('1455.0000', $request->refresh()->bazaar_price);
        $this->assertNull($accepted->refresh()->bazaar_price);
    }

    public function test_invalid_bazaar_prices_are_rejected(): void
    {
        $staff = $this->createStaff('Employee');
        $client = Client::factory()->create();
        $request = $this->createRequest($client);

        $this->actingAs($staff, 'web');

        foreach (['0', '-1', '1.2345', '1000000000.0001'] as $price) {
            $this->from(route('trade-requests.show', $request))
                ->post(route('trade-requests.price.store', $request), [
                    'bazaar_price' => $price,
                ])
                ->assertSessionHasErrors('bazaar_price');
        }

        $this->assertDatabaseCount('chat_messages', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_price_with_a_total_that_cannot_be_completed_is_refused(): void
    {
        $request = $this->createRequest(Client::factory()->create(), ['quantity' => '0.0001']);

        $this->actingAs($this->createStaff('Employee'), 'web')
            ->post(route('trade-requests.price.store', $request), ['bazaar_price' => '0.001'])
            ->assertSessionHasErrors('total');

        $this->assertSame(TradeRequestStatus::New, $request->refresh()->status);
        $this->assertNull($request->bazaar_price);
        $this->assertSame(0, ChatMessage::query()->count());
    }

    public function test_client_accepts_or_rejects_the_bazaar_price_and_audit_is_written(): void
    {
        $client = Client::factory()->create();
        $accepted = $this->createRequest($client, [
            'status' => TradeRequestStatus::PriceSent,
            'bazaar_price' => '1455.0000',
            'price_sent_at' => now(),
        ]);
        $rejected = $this->createRequest($client, [
            'status' => TradeRequestStatus::PriceSent,
            'bazaar_price' => '1455.0000',
            'price_sent_at' => now(),
        ]);

        $this->actingAs($client, 'client')
            ->get(route('client.trade-requests.show', $accepted))
            ->assertOk()
            ->assertSee('Confirm the bazaar price')
            ->assertSee('14,550');

        $this->post(route('client.trade-requests.accept', $accepted))
            ->assertRedirect(route('client.trade-requests.show', $accepted));
        $accepted->refresh();
        $this->assertSame(TradeRequestStatus::Accepted, $accepted->status);
        $this->assertSame(ClientDecision::Accepted, $accepted->client_decision);
        $this->assertNotNull($accepted->decision_at);

        $this->post(route('client.trade-requests.reject', $rejected))
            ->assertRedirect(route('client.trade-requests.show', $rejected));
        $rejected->refresh();
        $this->assertSame(TradeRequestStatus::Rejected, $rejected->status);
        $this->assertSame(ClientDecision::Rejected, $rejected->client_decision);
        $this->assertNotNull($rejected->decision_at);

        $this->assertSame(1, AuditLog::query()->where('action', AuditAction::Accepted)->count());
        $this->assertSame(1, AuditLog::query()->where('action', AuditAction::Rejected)->count());

        $this->get(route('client.trade-requests.show', $accepted))
            ->assertSee('You accepted the price. The office will complete the trade.');
        $this->get(route('client.trade-requests.show', $rejected))
            ->assertSee('You rejected the price. You can send a new request.');

        Auth::guard('client')->logout();
        $staff = $this->createStaff('Employee');
        $this->actingAs($staff, 'web')
            ->get(route('trade-requests.show', $accepted))
            ->assertOk()
            ->assertSee('Accepted')
            ->assertSee(LocalTime::format($accepted->decision_at))
            ->assertSee('14,550');
    }

    public function test_client_cannot_answer_twice_without_a_price_or_after_cancellation(): void
    {
        $client = Client::factory()->create();
        $answered = $this->createRequest($client, [
            'status' => TradeRequestStatus::PriceSent,
            'bazaar_price' => '1455.0000',
            'price_sent_at' => now(),
        ]);
        $newRequest = $this->createRequest($client);
        $cancelled = $this->createRequest($client, [
            'status' => TradeRequestStatus::Cancelled,
            'bazaar_price' => '1455.0000',
            'price_sent_at' => now(),
        ]);

        $this->actingAs($client, 'client');

        $this->post(route('client.trade-requests.accept', $answered))->assertRedirect();
        $this->from(route('client.trade-requests.show', $answered))
            ->post(route('client.trade-requests.reject', $answered))
            ->assertSessionHasErrors('status');

        foreach ([$newRequest, $cancelled] as $request) {
            $this->from(route('client.trade-requests.show', $request))
                ->post(route('client.trade-requests.accept', $request))
                ->assertSessionHasErrors('status');
        }

        $this->assertSame(ClientDecision::Accepted, $answered->refresh()->client_decision);
        $this->assertSame(ClientDecision::Pending, $newRequest->refresh()->client_decision);
        $this->assertSame(ClientDecision::Pending, $cancelled->refresh()->client_decision);
    }

    public function test_client_cannot_answer_another_clients_request_and_cannot_cancel_after_accepting(): void
    {
        $client = Client::factory()->create();
        $otherClient = Client::factory()->create();
        $request = $this->createRequest($otherClient, [
            'status' => TradeRequestStatus::PriceSent,
            'bazaar_price' => '1455.0000',
            'price_sent_at' => now(),
        ]);

        $this->actingAs($client, 'client')
            ->post(route('client.trade-requests.accept', $request))
            ->assertNotFound();

        $accepted = $this->createRequest($client, [
            'status' => TradeRequestStatus::Accepted,
            'client_decision' => ClientDecision::Accepted,
            'bazaar_price' => '1455.0000',
            'price_sent_at' => now(),
            'decision_at' => now(),
        ]);

        $this->from(route('client.trade-requests.show', $accepted))
            ->post(route('client.trade-requests.cancel', $accepted))
            ->assertSessionHasErrors('status');

        $this->assertSame(TradeRequestStatus::Accepted, $accepted->refresh()->status);
    }

    public function test_client_and_staff_can_send_chat_messages_while_open_and_closed_requests_are_blocked(): void
    {
        $client = Client::factory()->create();
        $staff = $this->createStaff('Employee');
        $open = $this->createRequest($client, [
            'status' => TradeRequestStatus::PriceSent,
            'bazaar_price' => '1455.0000',
            'price_sent_at' => now(),
        ]);

        $this->actingAs($client, 'client')
            ->postJson(route('client.trade-requests.messages.store', $open), [
                'message_text' => 'Client message',
            ])
            ->assertCreated()
            ->assertJsonPath('message.message_text', 'Client message')
            ->assertJsonPath('message.sender_name', $client->full_name);

        $this->actingAs($staff, 'web')
            ->postJson(route('trade-requests.messages.store', $open), [
                'message_text' => 'Staff message',
            ])
            ->assertCreated()
            ->assertJsonPath('message.sender_name', $staff->full_name);

        foreach ([TradeRequestStatus::Rejected, TradeRequestStatus::Cancelled, TradeRequestStatus::Completed] as $status) {
            $closed = $this->createRequest($client, [
                'status' => $status,
                'client_decision' => $status === TradeRequestStatus::Rejected
                    ? ClientDecision::Rejected
                    : ClientDecision::Pending,
            ]);

            $this->actingAs($client, 'client')
                ->postJson(route('client.trade-requests.messages.store', $closed), [
                    'message_text' => 'Blocked',
                ])
                ->assertUnprocessable();

            $this->actingAs($staff, 'web')
                ->postJson(route('trade-requests.messages.store', $closed), [
                    'message_text' => 'Blocked',
                ])
                ->assertUnprocessable();
        }

        $this->assertSame(2, ChatMessage::query()->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_chat_validation_rejects_empty_and_long_messages_and_html_is_rendered_as_text(): void
    {
        $client = Client::factory()->create();
        $request = $this->createRequest($client, [
            'status' => TradeRequestStatus::Accepted,
            'client_decision' => ClientDecision::Accepted,
        ]);

        $this->actingAs($client, 'client');

        $this->postJson(route('client.trade-requests.messages.store', $request), [
            'message_text' => '   ',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message_text');

        $this->postJson(route('client.trade-requests.messages.store', $request), [
            'message_text' => str_repeat('a', 1001),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message_text');

        $html = '<script>alert("x")</script>';
        $this->postJson(route('client.trade-requests.messages.store', $request), [
            'message_text' => $html,
        ])
            ->assertCreated()
            ->assertJsonPath('message.message_text', $html);

        $this->getJson(route('client.trade-requests.messages.poll', $request, ['after_id' => 0]))
            ->assertOk()
            ->assertJsonPath('messages.0.message_text', $html);

        $this->createChatMessage($request, $client, 'Second');
        $this->get(route('client.trade-requests.show', $request))
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false)
            ->assertSeeInOrder([
                '<script>alert("x")</script>',
                'Second',
            ]);
    }

    public function test_polling_returns_only_messages_after_the_given_id_and_enforces_ownership(): void
    {
        $client = Client::factory()->create();
        $otherClient = Client::factory()->create();
        $staff = $this->createStaff('Employee');
        $request = $this->createRequest($client, [
            'status' => TradeRequestStatus::PriceSent,
            'bazaar_price' => '1455.0000',
            'price_sent_at' => now(),
        ]);
        $first = $this->createChatMessage($request, $client, 'First');
        $second = $this->createChatMessage($request, $staff, 'Second');

        $this->actingAs($client, 'client')
            ->getJson(route('client.trade-requests.messages.poll', [
                'tradeRequest' => $request,
                'after_id' => $first->id,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.id', $second->id)
            ->assertJsonPath('status', 'price_sent');

        $this->actingAs($staff, 'web')
            ->getJson(route('trade-requests.messages.poll', [
                'tradeRequest' => $request,
                'after_id' => $first->id,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.id', $second->id);

        $this->actingAs($otherClient, 'client')
            ->getJson(route('client.trade-requests.messages.poll', [
                'tradeRequest' => $request,
                'after_id' => 0,
            ]))
            ->assertNotFound();
    }

    public function test_chat_messages_cannot_be_updated_or_deleted(): void
    {
        $client = Client::factory()->create();
        $request = $this->createRequest($client);
        $message = $this->createChatMessage($request, $client, 'Original');

        try {
            $message->update(['message_text' => 'Changed']);
            $this->fail('Chat message update should throw.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        try {
            $message->delete();
            $this->fail('Chat message delete should throw.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        $this->assertSame('Original', $message->refresh()->message_text);
    }

    public function test_guest_and_wrong_guard_are_blocked_from_phase_6_routes(): void
    {
        $client = Client::factory()->create();
        $request = $this->createRequest($client);

        $this->post(route('trade-requests.price.store', $request))->assertRedirect(route('login'));
        $this->post(route('client.trade-requests.accept', $request))->assertRedirect(route('client.login'));

        $this->actingAs($client, 'client')
            ->get(route('trade-requests.show', $request))
            ->assertRedirect(route('client.dashboard'));

        Auth::guard('client')->logout();

        $staff = $this->createStaff('Employee');
        $this->actingAs($staff, 'web')
            ->get(route('client.trade-requests.show', $request))
            ->assertRedirect(route('dashboard'));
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

    private function createChatMessage(
        TradeRequest $tradeRequest,
        Client|User $sender,
        string $text,
    ): ChatMessage {
        $message = new ChatMessage([
            'trade_request_id' => $tradeRequest->id,
            'message_text' => $text,
            'is_price_message' => false,
            'sent_at' => now(),
        ]);
        $message->sender()->associate($sender);
        $message->save();

        return $message;
    }

    private function createStaff(string $roleName): User
    {
        $role = Role::query()->where('name', $roleName)->firstOrFail();

        return User::factory()->create(['role_id' => $role->id]);
    }
}
