<?php

namespace Tests\Feature\Auth;

use App\Enums\ClientStatus;
use App\Enums\UserStatus;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_authenticate_using_the_login_screen(): void
    {
        $staff = User::factory()->create();

        $response = $this->post(route('login'), [
            'email' => $staff->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($staff, 'web');
        $this->assertGuest('client');
        $response->assertRedirect(route('dashboard'));
    }

    public function test_the_guessed_staff_login_address_opens_the_staff_login(): void
    {
        $this->get('/staff/login')->assertRedirect('/login');
        $this->followingRedirects()->get('/staff/login')->assertOk()->assertSee('action="'.route('login').'"', false);
    }

    public function test_client_can_authenticate_using_the_client_login_screen(): void
    {
        $client = Client::factory()->create();

        $response = $this->post(route('client.login'), [
            'email' => $client->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($client, 'client');
        $this->assertGuest('web');
        $response->assertRedirect(route('client.dashboard'));
    }

    public function test_inactive_staff_cannot_log_in(): void
    {
        $staff = User::factory()->create([
            'status' => UserStatus::Inactive,
        ]);

        $response = $this->from(route('login'))->post(route('login'), [
            'email' => $staff->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'Your account is inactive. Please contact the office owner.',
        ]);
        $this->assertGuest('web');
    }

    public function test_inactive_client_cannot_log_in(): void
    {
        $client = Client::factory()->create([
            'status' => ClientStatus::Inactive,
        ]);

        $response = $this->from(route('client.login'))->post(route('client.login'), [
            'email' => $client->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'Your account is inactive. Please contact the office.',
        ]);
        $this->assertGuest('client');
    }

    public function test_an_inactive_staff_account_is_logged_out_on_the_next_request(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff, 'web')->get(route('dashboard'))->assertOk();
        $staff->update(['status' => UserStatus::Inactive]);

        $response = $this->get('/');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_an_inactive_client_account_is_logged_out_on_the_next_request(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($client, 'client')->get(route('client.dashboard'))->assertOk();
        $client->update(['status' => ClientStatus::Inactive]);

        $response = $this->get('/');

        $response->assertRedirect(route('client.login'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest('client');
    }

    public function test_client_cannot_open_staff_dashboard(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($client, 'client')
            ->get(route('dashboard'))
            ->assertRedirect(route('client.dashboard'));
    }

    public function test_staff_cannot_open_client_dashboard(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff, 'web')
            ->get(route('client.dashboard'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_guests_are_redirected_to_the_login_for_the_requested_account_type(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('client.dashboard'))->assertRedirect(route('client.login'));
    }

    public function test_authenticated_staff_is_redirected_to_the_staff_dashboard_from_a_login_page(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff, 'web')
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_authenticated_client_is_redirected_to_the_client_dashboard_from_a_login_page(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($client, 'client')
            ->get(route('login'))
            ->assertRedirect(route('client.dashboard'));
    }

    public function test_authenticated_staff_is_redirected_from_the_client_login_page(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff, 'web')
            ->get(route('client.login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_staff_and_client_can_log_out(): void
    {
        $staff = User::factory()->create();

        $this->actingAs($staff, 'web')
            ->post(route('logout'))
            ->assertRedirect(route('login'));
        $this->assertGuest('web');

        $client = Client::factory()->create();

        $this->actingAs($client, 'client')
            ->post(route('client.logout'))
            ->assertRedirect(route('client.login'));
        $this->assertGuest('client');
    }

    public function test_employee_is_blocked_from_an_office_owner_route(): void
    {
        Route::middleware(['auth:web', 'account.active:web', 'role:Office Owner'])
            ->get('/testing/office-owner-only', static fn (): string => 'allowed');

        $employee = User::factory()->create();

        $this->actingAs($employee, 'web')
            ->get('/testing/office-owner-only')
            ->assertForbidden();
    }

    public function test_registration_password_reset_and_email_verification_routes_are_unavailable(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
        $this->get('/verify-email')->assertNotFound();
    }
}
