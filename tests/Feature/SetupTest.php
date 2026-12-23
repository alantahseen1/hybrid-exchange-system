<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientBalance;
use App\Models\TradeRequest;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_data_shows_every_step_and_its_balances_are_correct(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(
            ['accepted', 'cancelled', 'completed', 'new', 'price_sent', 'rejected'],
            TradeRequest::query()->toBase()->distinct()->orderBy('status')->pluck('status')->all(),
        );
        $this->assertSame(0, Transaction::query()->where('created_at', '>', now())->count());

        // Every balance is what was added by hand, plus and minus the completed trades.
        $expected = [];
        foreach (DB::table('audit_logs')->where('action', 'balance_added')->get() as $log) {
            preg_match('/^Added ([\d.]+)(?: mithqal \(([\d.,]+) g\))? (\w+) to (.+?)(?:\. Note.*)?\.$/', $log->details, $parts);
            $key = Client::query()->where('full_name', $parts[4])->sole()->id.'-'.DB::table('assets')->where('code', $parts[3])->value('id');
            $expected[$key] = str_replace(',', '', $parts[2] ?: $parts[1]);
        }
        foreach (Transaction::query()->whereNotNull('client_id')->get() as $trade) {
            $sign = $trade->trade_type->value === 'buy' ? 1 : -1;
            foreach ([[$trade->asset_id, $trade->quantity, $sign], [$trade->counter_asset_id, $trade->total_amount, -$sign]] as [$asset, $amount, $direction]) {
                $key = $trade->client_id.'-'.$asset;
                $expected[$key] = bcadd($expected[$key] ?? '0', bcmul($amount, (string) $direction, 4), 4);
            }
        }
        $balances = ClientBalance::query()->get()->mapWithKeys(fn ($balance): array => [$balance->client_id.'-'.$balance->asset_id => $balance->amount]);
        $this->assertCount(count($expected), $balances);
        foreach ($expected as $key => $amount) {
            $this->assertSame(0, bccomp($amount, $balances[$key], 4), $key);
        }

        // The presentation can complete the accepted request and the one that waits for an answer.
        foreach (TradeRequest::query()->whereIn('status', ['accepted', 'price_sent'])->get() as $request) {
            $dinars = ClientBalance::query()->where('client_id', $request->client_id)->where('asset_id', $request->counter_asset_id)->value('amount');
            $this->assertGreaterThan(0, bccomp($dinars, bcmul($request->quantity, $request->bazaar_price, 4), 4));
        }

        foreach (['web' => User::class, 'client' => Client::class] as $guard => $model) {
            foreach ($model::query()->get() as $account) {
                $this->actingAs($account, $guard)->get($guard === 'web' ? '/dashboard' : '/client/transactions')->assertOk();
            }
        }
    }

    public function test_the_demo_data_is_refused_in_the_real_database(): void
    {
        $connection = DB::connection();
        $name = $connection->getDatabaseName();
        $connection->setDatabaseName('hybrid_exchange');

        try {
            $this->assertThrows(fn () => app(DemoSeeder::class)->run(), \RuntimeException::class);
        } finally {
            $connection->setDatabaseName($name);
        }

        $this->assertDatabaseCount('users', 0);
    }

    public function test_the_first_owner_is_created_with_a_hidden_password_and_can_log_in(): void
    {
        $this->artisan('owner:create')
            ->expectsQuestion('Full name', 'First Owner')
            ->expectsQuestion('Email', 'first@example.com')
            ->expectsQuestion('Password (at least 8 characters, it is not shown)', 'a-long-password')
            ->expectsQuestion('Password again', 'a-long-password')
            ->assertSuccessful();

        $owner = User::query()->sole();
        $this->assertTrue(Hash::check('a-long-password', $owner->password));
        $this->assertDatabaseCount('assets', 7);
        $this->post('/login', ['email' => 'first@example.com', 'password' => 'a-long-password'])->assertRedirect('/dashboard');
        $this->get('/audit-logs')->assertOk();

        $this->artisan('owner:create')
            ->expectsQuestion('Full name', 'Second')
            ->expectsQuestion('Email', 'first@example.com')
            ->expectsQuestion('Password (at least 8 characters, it is not shown)', 'short')
            ->expectsQuestion('Password again', 'other')
            ->assertFailed();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_a_production_website_gets_no_test_accounts_and_no_demo(): void
    {
        $this->app['env'] = 'production';
        $this->artisan('db:seed --force')->assertSuccessful();
        $this->artisan('demo --no-server')->assertFailed();
        $this->app['env'] = 'testing';

        $this->assertDatabaseCount('roles', 2);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('clients', 0);
    }
}
