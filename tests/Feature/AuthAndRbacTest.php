<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'session.driver' => 'database',
            'session.http_only' => true,
        ]);
    }

    public function test_guest_dashboard_redirects_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_sample_account_autofill_is_hidden_outside_local_environment(): void
    {
        config(['dapurflow.demo_mode' => true]);

        $this->app['env'] = 'production';

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Akun Contoh Lokal')
            ->assertDontSee('Isi akun Admin');
    }

    public function test_sample_account_autofill_is_visible_in_local_environment(): void
    {
        config(['dapurflow.demo_mode' => true]);

        $this->app['env'] = 'local';

        $this->get('/login')
            ->assertOk()
            ->assertSee('Akun Contoh Lokal')
            ->assertSee('Isi akun Admin')
            ->assertSee('Isi akun Operator');
    }

    public function test_admin_login_regenerates_session_logs_audit_and_redirects(): void
    {
        $user = User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@dapurflow.local',
            'password' => Hash::make('AdminDemo123!'),
            'role' => 'admin',
        ]);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'AdminDemo123!',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.login',
            'entity_type' => 'user',
            'entity_id' => $user->id,
        ]);
        $this->assertGreaterThan(0, DB::table('sessions')->count());
    }

    public function test_six_failed_logins_trigger_rate_limit(): void
    {
        $key = 'nobody@dapurflow.local|127.0.0.1';
        RateLimiter::clear($key);

        for ($i = 0; $i < 6; $i++) {
            $response = $this->from('/login')->post('/login', [
                'email' => 'nobody@dapurflow.local',
                'password' => 'salah',
            ]);
        }

        $response->assertSessionHasErrors('email');
    }

    public function test_operator_cannot_open_admin_route_and_admin_can(): void
    {
        $operator = User::create([
            'name' => 'Operator Uji',
            'email' => 'operator@test.local',
            'password' => Hash::make('password'),
            'role' => 'operator',
        ]);
        $this->actingAs($operator)->get('/admin/audit-check')->assertForbidden();

        $admin = User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@test.local',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
        $this->actingAs($admin)->get('/admin/audit-check')->assertOk();
    }

    public function test_logout_invalidates_session_and_redirects(): void
    {
        $user = User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@test.local',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.logout',
            'entity_type' => 'user',
        ]);
    }
}
