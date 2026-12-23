<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\ExchangeRate;
use App\Models\Role;
use App\Models\TradeRequest;
use App\Models\User;
use App\Support\LocalTime;
use Database\Seeders\AssetSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, AssetSeeder::class]);
        $this->owner = User::factory()->create(['role_id' => Role::query()->where('name', 'Office Owner')->value('id')]);
        $this->client = Client::factory()->create(['created_by' => $this->owner->id]);
    }

    public function test_every_answer_has_security_headers_and_private_pages_are_not_kept(): void
    {
        foreach (['/', '/login', '/no-such-page'] as $path) {
            $response = $this->get($path)->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'same-origin');
            $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
            $this->assertStringNotContainsString('no-store', $response->headers->get('Cache-Control'));
        }

        $this->assertStringContainsString('no-store', $this->actingAs($this->owner, 'web')->get('/clients')->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $this->actingAs($this->client, 'client')->get('/client/dashboard')->headers->get('Cache-Control'));
    }

    #[DataProvider('errors')]
    public function test_error_pages_are_shown_in_both_languages(int $code, string $english): void
    {
        config(['app.debug' => false]);
        Route::get('/test-error', fn () => abort($code));
        $kurdish = json_decode(file_get_contents(lang_path('ckb.json')), true)[$english];

        $this->get('/test-error')->assertStatus($code)->assertSee([$english, 'dir="ltr"'], false);
        $this->withUnencryptedCookie(SetLocale::COOKIE, 'ckb')->get('/test-error')
            ->assertStatus($code)->assertSee([$kurdish, 'dir="rtl"'], false);
    }

    public static function errors(): array
    {
        return [
            [403, 'You cannot open this page'], [404, 'Page not found'], [419, 'The page was open too long'],
            [429, 'Too many tries'], [500, 'Something went wrong'], [503, 'The website is being updated'],
        ];
    }

    public function test_a_wrong_address_is_kurdish_too_and_never_links_to_another_website(): void
    {
        $this->withUnencryptedCookie(SetLocale::COOKIE, 'ckb')
            ->get('/no-such-page', ['referer' => 'https://evil.example/x'])
            ->assertNotFound()->assertSee('پەڕەکە نەدۆزرایەوە')->assertDontSee('evil.example');
        $this->get('/no-such-page', ['referer' => url('/login')])->assertSee('href="'.url('/login').'"', false);
    }

    public function test_opening_a_form_address_directly_shows_the_error_page(): void
    {
        config(['app.debug' => false]);

        foreach (['/logout', '/staff/1', '/language/ckb'] as $path) {
            $this->get($path)->assertStatus(405)->assertSee('Page not found');
        }
    }

    public function test_an_unexpected_error_shows_no_technical_details(): void
    {
        config(['app.debug' => false]);
        Route::get('/test-error', fn () => throw new \RuntimeException('secret details'));

        $this->get('/test-error')->assertStatus(500)->assertSee('Something went wrong')->assertDontSee('secret details');
    }

    public function test_a_list_as_search_text_is_refused_without_an_error_page(): void
    {
        $this->actingAs($this->owner, 'web');

        foreach (['/clients', '/staff'] as $path) {
            $this->get($path.'?search[]=a')->assertRedirect()->assertSessionHasErrors('search');
            $this->get($path.'?status=other')->assertRedirect()->assertSessionHasErrors('status');
            $this->get($path.'?search=&status=')->assertOk();
        }
    }

    public function test_a_balance_entry_has_a_largest_amount(): void
    {
        $this->actingAs($this->owner, 'web');
        $store = fn (string $amount) => $this->post(route('clients.balances.store', $this->client), [
            'asset_id' => Asset::query()->where('code', 'IQD')->value('id'), 'amount' => $amount,
        ]);

        $store('1000000000000.0001')->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('client_balances', 0);
        $store('1000000000000')->assertSessionHasNoErrors();
    }

    public function test_a_client_cannot_flood_the_office_with_requests_or_messages(): void
    {
        $usd = Asset::query()->where('code', 'USD')->sole();
        ExchangeRate::query()->create(['asset_id' => $usd->id, 'price' => '1700', 'fetched_at' => now()]);
        $trade = ['trade_type' => 'buy', 'asset_id' => $usd->id, 'counter_asset_id' => Asset::query()->where('code', 'IQD')->value('id'), 'quantity' => '1'];
        $this->actingAs($this->client, 'client');

        foreach (range(1, 10) as $ignored) {
            $this->post(route('client.trade-requests.store'), $trade)->assertSessionHasNoErrors()->assertRedirect();
        }
        $this->post(route('client.trade-requests.store'), $trade)->assertTooManyRequests();
        $this->assertDatabaseCount('trade_requests', 10);

        $request = TradeRequest::query()->firstOrFail();
        foreach (range(1, 30) as $ignored) {
            $this->postJson(route('client.trade-requests.messages.store', $request), ['message_text' => 'Hi'])->assertSuccessful();
        }
        $this->postJson(route('client.trade-requests.messages.store', $request), ['message_text' => 'Hi'])->assertTooManyRequests();

        // A limit belongs to one person: the office and other clients can go on.
        $this->actingAs($this->owner, 'web')
            ->postJson(route('trade-requests.messages.store', $request), ['message_text' => 'Hi'])->assertSuccessful();
        $this->travel(61)->seconds();
        $this->actingAs($this->client, 'client')->post(route('client.trade-requests.store'), $trade)->assertRedirect();
    }

    public function test_times_and_date_filters_use_the_time_of_kurdistan(): void
    {
        $this->assertSame('2026-01-11 02:30', LocalTime::format(Carbon::parse('2026-01-10 23:30:00')));

        $log = new AuditLog(['actor_type' => 'staff', 'actor_id' => $this->owner->id, 'action' => 'client_created', 'entity_type' => 'client', 'entity_id' => $this->client->id]);
        $log->created_at = '2026-01-10 23:30:00';
        $log->save();
        $this->assertSame('2026-01-10 23:30:00', AuditLog::query()->toBase()->value('created_at'));

        $this->actingAs($this->owner, 'web');
        $this->get('/audit-logs?date_from=2026-01-11&date_to=2026-01-11')->assertSee('2026-01-11 02:30:00');
        $this->get('/audit-logs?date_to=2026-01-10')->assertDontSee('2026-01-11 02:30:00');
    }
}
