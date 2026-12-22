<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\ChatMessage;
use App\Models\Client;
use App\Models\Role;
use App\Models\TradeRequest;
use App\Models\User;
use Database\Seeders\AssetSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private Client $client;

    private Client $otherClient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, AssetSeeder::class]);
        $this->staff = User::factory()->create(['full_name' => 'Sara Staff', 'role_id' => Role::query()->where('name', 'Employee')->value('id')]);
        $this->client = Client::factory()->create(['full_name' => 'Karwan <b>Ali</b>', 'created_by' => $this->staff->id]);
        $this->otherClient = Client::factory()->create(['created_by' => $this->staff->id]);
    }

    public function test_staff_see_new_requests_until_they_have_a_price(): void
    {
        $this->asStaff()->getJson(route('notifications'))->assertExactJson(['waiting' => 0, 'items' => []]);

        $request = $this->request('new', ['created_at' => '2026-01-10 21:30:00']);
        $this->getJson(route('notifications'))->assertJsonPath('waiting', 1)->assertJsonCount(1, 'items')->assertJsonPath('items.0', [
            'key' => 'request:'.$request->id,
            'marker' => $request->id.'-'.$request->created_at->getTimestamp(),
            'kind' => 'request',
            'request_id' => $request->id,
            'title' => 'New trade request',
            'name' => 'Karwan <b>Ali</b>',
            'text' => 'Buy: 80 mithqal (400 g), Gold 18K',
            'time' => '2026-01-11 00:30',
            'sort' => '20260111003000',
            'url' => route('trade-requests.show', $request),
        ]);

        $request->update(['status' => 'price_sent']);
        $this->getJson(route('notifications'))->assertExactJson(['waiting' => 0, 'items' => []]);
    }

    public function test_a_client_sees_only_the_prices_for_their_own_requests_until_they_answer(): void
    {
        $priced = ['bazaar_price' => '146000', 'price_sent_at' => now(), 'price_entered_by' => $this->staff->id];
        $request = $this->request('price_sent', $priced);
        $this->request('price_sent', ['client_id' => $this->otherClient->id, ...$priced]);
        $this->request('new');

        $this->asClient()->getJson(route('client.notifications'))
            ->assertJsonPath('waiting', 1)->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.title', 'The office sent you a price')
            ->assertJsonPath('items.0.name', '730,000 IQD / mithqal')
            ->assertJsonPath('items.0.url', route('client.trade-requests.show', $request));

        $request->update(['status' => 'accepted']);
        $this->getJson(route('client.notifications'))->assertExactJson(['waiting' => 0, 'items' => []]);
    }

    public function test_a_message_tells_only_the_other_side_until_that_side_answers(): void
    {
        $request = $this->request('accepted');
        $this->say($request, $this->client, 'Hello, is my gold ready?');

        $this->asStaff()->getJson(route('notifications'))->assertJsonPath('waiting', 0)->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.key', 'chat:'.$request->id)
            ->assertJsonPath('items.0.title', 'New message in request #'.$request->id)
            ->assertJsonPath('items.0.text', 'Hello, is my gold ready?');
        $this->asClient()->getJson(route('client.notifications'))->assertJsonCount(0, 'items');

        $this->say($request, $this->staff, str_repeat('Long ', 100));
        $answer = $this->getJson(route('client.notifications'))->assertJsonCount(1, 'items')->assertJsonPath('items.0.name', 'Sara Staff');
        $this->assertLessThanOrEqual(83, mb_strlen($answer->json('items.0.text')));
        $this->asStaff()->getJson(route('notifications'))->assertJsonCount(0, 'items');

        // Another client must never see it, and a closed request has no news.
        $this->actingAs($this->otherClient, 'client')->getJson(route('client.notifications'))->assertJsonCount(0, 'items');
        $request->update(['status' => 'completed']);
        $this->asClient()->getJson(route('client.notifications'))->assertJsonCount(0, 'items');
    }

    public function test_the_price_message_is_not_a_second_notification(): void
    {
        $request = $this->request('price_sent', ['bazaar_price' => '146000', 'price_sent_at' => now()]);
        $this->say($request, $this->staff, 'The bazaar price now is ...', true);

        $this->asClient()->getJson(route('client.notifications'))->assertJsonCount(1, 'items')->assertJsonPath('items.0.kind', 'price');
    }

    public function test_every_page_has_the_notifications_and_only_the_home_page_keeps_them_open(): void
    {
        $request = $this->request('new');
        $this->asStaff()->get('/dashboard')->assertSee('data-stays', false)->assertDontSee('<b>Ali</b>', false);
        foreach (['/clients', '/transactions', '/office-prices', '/profile'] as $page) {
            $this->get($page)->assertSee('data-notifications=', false)->assertDontSee('data-stays', false);
        }
        $this->get('/trade-requests')->assertSee('data-lists-requests', false);
        $this->get('/trade-requests?status=completed')->assertDontSee('data-lists-requests', false);
        $this->get(route('trade-requests.show', $request))->assertSee('data-open-request="'.$request->id.'"', false);

        $this->asClient()->get('/client/dashboard')->assertSee('data-stays', false)->assertSee('data-account="client-'.$this->client->id.'"', false);
        $this->get('/client/trade-requests')->assertSee('data-idle-minutes', false)->assertDontSee('data-stays', false);
        $this->get(route('client.trade-requests.show', $request))->assertSee('data-open-request="'.$request->id.'"', false);
    }

    public function test_each_side_can_only_ask_for_its_own_notifications(): void
    {
        $this->getJson(route('notifications'))->assertUnauthorized();
        $this->getJson(route('client.notifications'))->assertUnauthorized();
        $this->asClient()->get(route('notifications'))->assertRedirect(route('client.dashboard'));
        $this->asStaff()->get(route('client.notifications'))->assertRedirect(route('dashboard'));
    }

    public function test_many_requests_and_chats_need_only_a_few_queries(): void
    {
        foreach (range(1, 25) as $ignored) {
            $this->say($this->request('new'), $this->client, 'Hi');
        }

        $this->asStaff()->getJson(route('notifications'));
        DB::enableQueryLog();
        $this->getJson(route('notifications'))->assertJsonPath('waiting', 25)->assertJsonCount(40, 'items');
        $this->assertLessThanOrEqual(9, count(DB::getQueryLog()));
    }

    /** @param array<string, mixed> $changes */
    private function request(string $status, array $changes = []): TradeRequest
    {
        $request = (new TradeRequest)->forceFill([
            'client_id' => $this->client->id,
            'trade_type' => 'buy',
            'asset_id' => Asset::query()->where('code', 'GOLD18K')->value('id'),
            'counter_asset_id' => Asset::query()->where('code', 'IQD')->value('id'),
            'quantity' => '400',
            'reference_price' => '150000',
            'client_decision' => 'pending',
            'status' => $status,
            ...$changes,
        ]);
        $request->save();

        return $request;
    }

    private function say(TradeRequest $request, Model $sender, string $text, bool $isPrice = false): void
    {
        $message = new ChatMessage(['trade_request_id' => $request->id, 'message_text' => $text, 'is_price_message' => $isPrice, 'sent_at' => now()]);
        $message->sender()->associate($sender);
        $message->save();
    }

    private function asStaff(): static
    {
        Auth::guard('client')->logout();

        return $this->actingAs($this->staff, 'web');
    }

    private function asClient(): static
    {
        Auth::guard('web')->logout();

        return $this->actingAs($this->client, 'client');
    }
}
