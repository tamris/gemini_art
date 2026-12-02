<?php

namespace Tests\Feature;

use App\Http\Middleware\EnforceDailySessionCutoff;
use App\Models\Branch;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DailySessionCutoffTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'name' => 'Cabang Keturen',
            'code' => 'KTR',
            'address' => 'Jl. Keturen No. 1',
            'phone' => '08123456789',
        ]);

        $this->cashier = User::create([
            'name' => 'Siti Kasir',
            'email' => 'siti.session@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'cashier',
            'branch_id' => $this->branch->id,
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_session_logged_in_before_daily_cutoff_is_automatically_logged_out(): void
    {
        // Current time: 08:00 WIB today (after 05:00 WIB cutoff)
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 8, 0, 0, 'Asia/Jakarta'));

        // User logged in yesterday at 16:00 WIB (before today's 05:00 WIB cutoff)
        $yesterdayLogin = Carbon::create(2026, 12, 1, 16, 0, 0, 'Asia/Jakarta')->timestamp;

        $response = $this->actingAs($this->cashier)
            ->withSession([EnforceDailySessionCutoff::SESSION_LOGIN_KEY => $yesterdayLogin])
            ->get(route('dashboard'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('info');
        $this->assertGuest();
    }

    public function test_late_night_session_before_0500_cutoff_stays_authenticated(): void
    {
        // Current time: 02:30 WIB (overtime before 05:00 WIB cutoff; last cutoff was yesterday 05:00 WIB)
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 2, 30, 0, 'Asia/Jakarta'));

        // User logged in yesterday at 22:00 WIB (after yesterday's 05:00 WIB cutoff)
        $eveningLogin = Carbon::create(2026, 12, 1, 22, 0, 0, 'Asia/Jakarta')->timestamp;

        $response = $this->actingAs($this->cashier)
            ->withSession([EnforceDailySessionCutoff::SESSION_LOGIN_KEY => $eveningLogin])
            ->get(route('dashboard'));

        $response->assertOk();
        $this->assertAuthenticatedAs($this->cashier);
    }

    public function test_fresh_login_after_0500_cutoff_stays_authenticated_all_day(): void
    {
        // Login at 06:15 WIB today
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 6, 15, 0, 'Asia/Jakarta'));

        $loginRes = $this->post(route('login.post'), [
            'email' => $this->cashier->email,
            'password' => 'secret123',
        ]);
        $loginRes->assertRedirect(route('dashboard'));
        $this->assertNotNull(session(EnforceDailySessionCutoff::SESSION_LOGIN_KEY));

        // Later same day at 17:45 WIB -> still authenticated
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 17, 45, 0, 'Asia/Jakarta'));
        $this->get(route('dashboard'))->assertOk();
        $this->assertAuthenticatedAs($this->cashier);

        // Next morning at 05:01 WIB -> automatically logged out
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 5, 1, 0, 'Asia/Jakarta'));
        $expiredRes = $this->get(route('dashboard'));
        $expiredRes->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_ajax_request_after_cutoff_returns_401_json(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 9, 0, 0, 'Asia/Jakarta'));
        $oldLogin = Carbon::create(2026, 12, 1, 14, 0, 0, 'Asia/Jakarta')->timestamp;

        $response = $this->actingAs($this->cashier)
            ->withSession([EnforceDailySessionCutoff::SESSION_LOGIN_KEY => $oldLogin])
            ->postJson(route('whats-new.acknowledge'));

        $response->assertUnauthorized()
            ->assertJson([
                'success' => false,
                'session_expired' => true,
            ]);
        $this->assertGuest();
    }

    public function test_deactivated_user_is_immediately_kicked_out_on_next_request(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 2, 10, 0, 0, 'Asia/Jakarta'));
        $freshLogin = Carbon::create(2026, 12, 2, 8, 30, 0, 'Asia/Jakarta')->timestamp;

        // Owner deactivates staff mid-shift
        $this->cashier->update(['is_active' => false]);

        $response = $this->actingAs($this->cashier->fresh())
            ->withSession([EnforceDailySessionCutoff::SESSION_LOGIN_KEY => $freshLogin])
            ->get(route('dashboard'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_quick_login_is_blocked_in_production_environment(): void
    {
        $this->app['env'] = 'production';

        $response = $this->withSession(['_token' => 'prod-csrf-token'])
            ->post(route('quick-login'), [
                '_token' => 'prod-csrf-token',
                'user_id' => $this->cashier->id,
            ]);

        $response->assertNotFound();
        $this->assertGuest();
    }
}
