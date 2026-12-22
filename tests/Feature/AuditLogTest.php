<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\ClientDecision;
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
use Database\Seeders\AssetSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, AssetSeeder::class]);
        $this->owner = $this->createStaff('Office Owner', 'Owner Person');
    }

    public function test_only_the_office_owner_can_open_the_audit_log(): void
    {
        $url = route('audit-logs.index');

        $this->get($url)->assertRedirect(route('login'));

        $this->actingAs(Client::factory()->create(), 'client')
            ->get($url)
            ->assertRedirect(route('client.dashboard'));
        Auth::guard('client')->logout();

        $this->actingAs($this->createStaff('Employee', 'Employee Person'), 'web');
        $this->get($url)->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSee($url);

        $this->actingAs($this->owner, 'web');
        $this->get($url)->assertOk()->assertSee('No audit log entries found.');
        $this->get(route('dashboard'))->assertOk()->assertSee($url);
    }

    public function test_an_inactive_owner_is_logged_out(): void
    {
        $this->owner->update(['status' => 'inactive']);

        $this->actingAs($this->owner, 'web')
            ->get(route('audit-logs.index'))
            ->assertRedirect(route('login'));
    }

    public function test_every_kind_of_record_is_shown_with_a_link_that_opens(): void
    {
        $client = Client::factory()->create(['full_name' => 'Client Person']);
        $asset = Asset::query()->where('code', 'USD')->firstOrFail();
        $iqd = Asset::query()->where('code', 'IQD')->firstOrFail();
        $trade = ['trade_type' => TradeType::Buy, 'asset_id' => $asset->id, 'counter_asset_id' => $iqd->id, 'quantity' => '1'];
        $request = TradeRequest::query()->create([
            ...$trade, 'client_id' => $client->id, 'reference_price' => '1450',
            'client_decision' => ClientDecision::Pending, 'status' => TradeRequestStatus::New,
        ]);
        $transaction = Transaction::query()->create([
            ...$trade, 'agreed_price' => '1450', 'total_amount' => '1450', 'executed_by' => $this->owner->id,
        ]);
        // Another balance first, so that the id of the balance is not the id of its client.
        ClientBalance::query()->create(['client_id' => $client->id, 'asset_id' => $iqd->id, 'amount' => '1']);
        $balance = ClientBalance::query()->create(['client_id' => $client->id, 'asset_id' => $asset->id, 'amount' => '1']);

        $this->log($client, AuditAction::RequestSent, $request, 'Details <b>text</b>');
        $this->log($this->owner, AuditAction::WalkInTradeRecorded, $transaction);
        $this->log($this->owner, AuditAction::BalanceAdded, $balance);
        $this->log($this->owner, AuditAction::ClientCreated, $client);

        $links = [
            route('trade-requests.show', $request),
            route('transactions.show', $transaction),
            route('clients.show', $client),
        ];
        $page = $this->actingAs($this->owner, 'web')->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSeeInOrder(['Client created', 'Balance of client #'.$client->id, 'Transaction #'.$transaction->id, 'Client Person', 'Request #'.$request->id])
            ->assertSee('Owner Person')
            ->assertSee('Details &lt;b&gt;text&lt;/b&gt;', false);

        foreach ($links as $link) {
            $page->assertSee('href="'.$link.'"', false);
            $this->get($link)->assertOk();
        }
    }

    public function test_filters_and_newest_first(): void
    {
        $employee = $this->createStaff('Employee', 'Sara Employee');
        // The same id as the employee, to prove that staff and clients are not mixed.
        $client = Client::factory()->create(['id' => $employee->id, 'full_name' => 'Karwan Client']);

        $old = $this->log($employee, AuditAction::ClientCreated, $client, at: '2026-01-10 23:59:59');
        $middle = $this->log($client, AuditAction::RequestSent, $client, at: '2026-01-11 00:00:00');
        $new = $this->log($this->owner, AuditAction::ClientCreated, $client, at: '2026-01-12 12:00:00');

        $this->actingAs($this->owner, 'web');
        $this->assertListed([], [$new, $middle, $old]);
        $this->assertListed(['search' => 'sara'], [$old]);
        $this->assertListed(['search' => 'karwan'], [$middle]);
        $this->assertListed(['search' => 'nobody'], []);
        $this->assertListed(['actor_type' => 'staff'], [$new, $old]);
        $this->assertListed(['actor_type' => 'client'], [$middle]);
        $this->assertListed(['action' => 'client_created'], [$new, $old]);
        $this->assertListed(['date_from' => '2026-01-11'], [$new, $middle]);
        $this->assertListed(['date_to' => '2026-01-10'], [$old]);
        $this->assertListed(['date_from' => '2026-01-11', 'date_to' => '2026-01-11'], [$middle]);
        // The name search must not widen the other filters.
        $this->assertListed(['search' => 'person', 'action' => 'request_sent'], []);
    }

    public function test_wrong_filters_are_refused(): void
    {
        $this->actingAs($this->owner, 'web')
            ->get(route('audit-logs.index', [
                'actor_type' => 'admin', 'action' => 'login', 'date_from' => '2026-02-02', 'date_to' => '2026-02-01', 'search' => ['x'],
            ]))
            ->assertSessionHasErrors(['actor_type', 'action', 'date_to', 'search']);
    }

    public function test_pages_keep_the_filters_and_the_number_of_queries_does_not_grow(): void
    {
        $client = Client::factory()->create();
        $this->actingAs($this->owner, 'web');

        $this->log($this->owner, AuditAction::ClientCreated, $client);
        $this->countQueries(); // The first visit also loads the role of the owner.
        $few = $this->countQueries();

        for ($i = 0; $i < 19; $i++) {
            $this->log($this->owner, AuditAction::ClientCreated, $client);
        }

        $this->assertSame($few, $this->countQueries());
        $this->get(route('audit-logs.index', ['action' => 'client_created']))
            ->assertViewHas('auditLogs', fn ($page): bool => $page->count() === 15 && $page->total() === 20)
            ->assertSee('action=client_created&amp;page=2', false);
        $this->get(route('audit-logs.index', ['action' => 'client_created', 'page' => 2]))
            ->assertViewHas('auditLogs', fn ($page): bool => $page->count() === 5);
    }

    public function test_the_audit_log_can_only_be_read(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route): bool => str_contains($route->uri(), 'audit'));

        $this->assertCount(1, $routes);
        $this->assertSame(['GET', 'HEAD'], $routes->first()->methods());
    }

    private function countQueries(): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('audit-logs.index'))->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    /**
     * @param  array<string, string>  $filters
     * @param  array<int, AuditLog>  $expected
     */
    private function assertListed(array $filters, array $expected): void
    {
        $ids = array_map(static fn (AuditLog $auditLog): int => $auditLog->id, $expected);

        $this->get(route('audit-logs.index', $filters))
            ->assertOk()
            ->assertViewHas('auditLogs', fn ($page): bool => $page->modelKeys() === $ids);
    }

    private function log(Model $actor, AuditAction $action, Model $entity, ?string $details = null, ?string $at = null): AuditLog
    {
        if ($at !== null) {
            $this->travelTo($at);
        }

        $auditLog = app(AuditLogger::class)->log($actor, $action, $entity, $details);
        $this->travelBack();

        return $auditLog;
    }

    private function createStaff(string $roleName, string $name): User
    {
        $role = Role::query()->where('name', $roleName)->firstOrFail();

        return User::factory()->create(['role_id' => $role->id, 'full_name' => $name]);
    }
}
