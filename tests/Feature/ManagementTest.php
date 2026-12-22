<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\ClientStatus;
use App\Enums\EntityType;
use App\Enums\UserStatus;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\ClientBalance;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AssetSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ManagementTest extends TestCase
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

    public function test_owner_can_create_and_edit_staff_accounts(): void
    {
        $owner = $this->createStaff('Office Owner');
        $employeeRole = Role::query()->where('name', 'Employee')->firstOrFail();

        $this->actingAs($owner, 'web')->get(route('staff.index'))->assertOk();
        $this->get(route('staff.create'))->assertOk();

        $this->post(route('staff.store'), [
            'full_name' => 'New Employee',
            'email' => 'new.employee@example.com',
            'role_id' => $employeeRole->id,
            'status' => 'active',
            'password' => 'initial-password',
            'password_confirmation' => 'initial-password',
        ])->assertRedirect(route('staff.index'));

        $staff = User::query()->where('email', 'new.employee@example.com')->firstOrFail();
        $this->get(route('staff.edit', $staff))->assertOk();
        $this->assertSame('New Employee', $staff->full_name);
        $this->assertTrue(Hash::check('initial-password', $staff->password));

        $ownerRole = Role::query()->where('name', 'Office Owner')->firstOrFail();

        $this->put(route('staff.update', $staff), [
            'full_name' => 'Updated Employee',
            'email' => 'updated.employee@example.com',
            'role_id' => $ownerRole->id,
            'status' => 'inactive',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('staff.index'));

        $staff->refresh();
        $this->assertSame('Updated Employee', $staff->full_name);
        $this->assertSame('updated.employee@example.com', $staff->email);
        $this->assertSame('Office Owner', $staff->role->name);
        $this->assertSame(UserStatus::Inactive, $staff->status);
        $this->assertTrue(Hash::check('initial-password', $staff->password));
    }

    public function test_employee_is_forbidden_from_staff_management(): void
    {
        $employee = $this->createStaff('Employee');

        $this->actingAs($employee, 'web')
            ->get(route('staff.index'))
            ->assertForbidden();
    }

    public function test_owner_cannot_deactivate_their_own_account_or_change_their_own_role(): void
    {
        $owner = $this->createStaff('Office Owner');

        $this->actingAs($owner, 'web')->put(route('staff.update', $owner), [
            'full_name' => $owner->full_name,
            'email' => $owner->email,
            'role_id' => $owner->role_id,
            'status' => 'inactive',
            'password' => '',
            'password_confirmation' => '',
        ])->assertSessionHasErrors('status');

        $employeeRole = Role::query()->where('name', 'Employee')->firstOrFail();

        $this->put(route('staff.update', $owner), [
            'full_name' => $owner->full_name,
            'email' => $owner->email,
            'role_id' => $employeeRole->id,
            'status' => 'active',
            'password' => '',
            'password_confirmation' => '',
        ])->assertSessionHasErrors('role_id');

        $owner->refresh();
        $this->assertSame(UserStatus::Active, $owner->status);
        $this->assertSame('Office Owner', $owner->role->name);
    }

    public function test_owner_can_create_and_search_clients_and_creation_is_audited(): void
    {
        $owner = $this->createStaff('Office Owner');

        $response = $this->actingAs($owner, 'web')->post(route('clients.store'), [
            'full_name' => 'Searchable Client',
            'phone' => '555-123',
            'email' => 'searchable@example.com',
            'password' => 'client-password',
            'password_confirmation' => 'client-password',
            'address' => 'Koya',
        ]);

        $client = Client::query()->where('email', 'searchable@example.com')->firstOrFail();
        $response->assertRedirect(route('clients.show', $client));
        $this->get(route('clients.show', $client))->assertOk();
        $this->get(route('clients.edit', $client))->assertOk();

        $this->assertSame($owner->id, $client->created_by);
        $this->assertSame(ClientStatus::Active, $client->status);
        $this->assertTrue(Hash::check('client-password', $client->password));

        $auditLog = AuditLog::query()->where('action', AuditAction::ClientCreated)->firstOrFail();
        $this->assertSame('staff', $auditLog->actor_type->value);
        $this->assertSame('client', $auditLog->entity_type->value);
        $this->assertSame($client->id, $auditLog->entity_id);

        $this->get(route('clients.index', ['search' => 'Searchable']))
            ->assertOk()
            ->assertSeeText('Searchable Client');
    }

    public function test_employee_can_create_and_search_clients(): void
    {
        $employee = $this->createStaff('Employee');
        $this->actingAs($employee, 'web')->get(route('clients.index'))->assertOk();
        $this->get(route('clients.create'))->assertOk();

        $this->post(route('clients.store'), [
            'full_name' => 'Employee Client',
            'phone' => '555-999',
            'email' => 'employee.client@example.com',
            'password' => 'client-password',
            'password_confirmation' => 'client-password',
            'address' => '',
        ])->assertRedirect();

        $client = Client::query()->where('email', 'employee.client@example.com')->firstOrFail();
        $this->assertSame($employee->id, $client->created_by);

        $this->get(route('clients.index', ['search' => '555-999']))
            ->assertOk()
            ->assertSeeText('Employee Client');
    }

    public function test_duplicate_client_email_is_rejected(): void
    {
        $employee = $this->createStaff('Employee');
        $client = Client::factory()->create(['email' => 'duplicate@example.com']);

        $this->actingAs($employee, 'web')->from(route('clients.create'))->post(route('clients.store'), [
            'full_name' => 'Duplicate Email',
            'phone' => '555-888',
            'email' => $client->email,
            'password' => 'client-password',
            'password_confirmation' => 'client-password',
        ])->assertSessionHasErrors('email');
    }

    public function test_manual_balance_entry_increases_existing_balance_and_logs_details(): void
    {
        $employee = $this->createStaff('Employee');
        $client = Client::factory()->create();
        $asset = Asset::query()->where('code', 'USD')->firstOrFail();
        $balance = ClientBalance::query()->create([
            'client_id' => $client->id,
            'asset_id' => $asset->id,
            'amount' => '120.0000',
        ]);

        $this->actingAs($employee, 'web')->post(route('clients.balances.store', $client), [
            'asset_id' => $asset->id,
            'amount' => '5000.2500',
            'note' => 'Cash deposit',
        ])->assertRedirect(route('clients.show', $client));

        $this->assertSame('5120.2500', $balance->refresh()->amount);
        $auditLog = AuditLog::query()->where('action', AuditAction::BalanceAdded)->firstOrFail();
        $this->assertSame($employee->id, $auditLog->actor_id);
        $this->assertSame('client_balance', $auditLog->entity_type->value);
        $this->assertSame($balance->id, $auditLog->entity_id);
        $this->assertStringContainsString('5000.2500 USD', $auditLog->details);
        $this->assertStringContainsString($client->full_name, $auditLog->details);
        $this->assertStringContainsString('Cash deposit', $auditLog->details);
    }

    public function test_the_add_balance_form_asks_for_confirmation_with_the_amount_and_the_client(): void
    {
        $client = Client::factory()->create(['full_name' => 'Aram <b>Ali</b>']);

        $this->actingAs($this->createStaff('Employee'), 'web')->get(route('clients.show', $client))->assertOk()
            ->assertSee('data-confirm-template="Add :amount?"', false)
            ->assertSee('It will be added to the balance of Aram <b>Ali</b>. A balance cannot be reduced later.')
            ->assertDontSee('Aram <b>Ali</b>', false)
            ->assertSee('data-unit="IQD"', false)
            ->assertSee('data-readable-amount', false);
    }

    public function test_manual_balance_entry_creates_a_balance_row_when_missing(): void
    {
        $owner = $this->createStaff('Office Owner');
        $client = Client::factory()->create();
        $asset = Asset::query()->where('code', 'IQD')->firstOrFail();

        $this->actingAs($owner, 'web')->post(route('clients.balances.store', $client), [
            'asset_id' => $asset->id,
            'amount' => '25000',
        ])->assertRedirect(route('clients.show', $client));

        $this->assertDatabaseHas('client_balances', [
            'client_id' => $client->id,
            'asset_id' => $asset->id,
            'amount' => '25000.0000',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => AuditAction::BalanceAdded->value,
            'entity_type' => EntityType::ClientBalance->value,
        ]);
    }

    public function test_manual_balance_entry_rejects_zero_and_negative_amounts(): void
    {
        $employee = $this->createStaff('Employee');
        $client = Client::factory()->create();
        $asset = Asset::query()->where('code', 'USD')->firstOrFail();

        foreach (['0', '-1'] as $amount) {
            $this->actingAs($employee, 'web')
                ->from(route('clients.show', $client))
                ->post(route('clients.balances.store', $client), [
                    'asset_id' => $asset->id,
                    'amount' => $amount,
                ])
                ->assertSessionHasErrors('amount');
        }

        $this->assertDatabaseCount('client_balances', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_manual_balance_entry_rejects_inactive_clients(): void
    {
        $employee = $this->createStaff('Employee');
        $client = Client::factory()->create(['status' => ClientStatus::Inactive]);
        $asset = Asset::query()->where('code', 'USD')->firstOrFail();

        $this->actingAs($employee, 'web')
            ->from(route('clients.show', $client))
            ->post(route('clients.balances.store', $client), [
                'asset_id' => $asset->id,
                'amount' => '100',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('client_balances', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_clients_and_guests_cannot_open_staff_or_client_management(): void
    {
        $client = Client::factory()->create();

        $this->get(route('staff.index'))->assertRedirect(route('login'));
        $this->get(route('clients.index'))->assertRedirect(route('login'));

        $this->actingAs($client, 'client')
            ->get(route('staff.index'))
            ->assertRedirect(route('client.dashboard'));
        $this->get(route('clients.index'))
            ->assertRedirect(route('client.dashboard'));
    }

    private function createStaff(string $roleName): User
    {
        $role = Role::query()->where('name', $roleName)->firstOrFail();

        return User::factory()->create([
            'role_id' => $role->id,
        ]);
    }
}
