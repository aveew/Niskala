<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_seeder_creates_default_admin_account_idempotently(): void
    {
        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertDatabaseCount('users', 1);

        $admin = User::query()->where('email', 'admin@niskala.id')->firstOrFail();

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('password123', $admin->password));
    }

    public function test_public_footer_shows_admin_login_link_and_guest_checkout_works_without_login(): void
    {
        config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');
        config()->set('services.midtrans.is_production', false);

        Mail::fake();
        Http::preventStrayRequests();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-guest-checkout-ok',
            ]),
        ]);

        $campaign = Campaign::query()->create([
            'title' => 'Bantuan Banjir Guest Checkout',
            'slug' => 'bantuan-banjir-guest-checkout',
            'description' => 'Donasi tetap terbuka tanpa login.',
            'target_amount' => 100000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Login Admin')
            ->assertSee('href="'.route('admin.login').'"', false);

        $this->get(route('campaigns.show', $campaign))->assertOk();

        $this->postJson(route('donations.store'), [
            'campaign_id' => $campaign->id,
            'donor_email' => 'guest@example.com',
            'amount' => 50000,
        ])->assertCreated()
            ->assertJsonPath('snap_token', 'snap-guest-checkout-ok');

        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_admin_login_for_all_protected_admin_routes(): void
    {
        $protectedRoutes = [
            route('admin.dashboard'),
            route('admin.campaigns.index'),
            route('admin.disasters.index'),
            route('admin.donations.index'),
            route('admin.reports.index'),
        ];

        foreach ($protectedRoutes as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_login_navigate_all_dashboard_sidebar_pages_and_logout(): void
    {
        $this->seed(AdminSeeder::class);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertViewIs('admin.login')
            ->assertSee('Masuk Panel Admin')
            ->assertSee('action="'.route('admin.login.submit').'"', false);

        $this->post(route('admin.login.submit'), [
            'email' => 'admin@niskala.id',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated();

        $this->get(route('admin.login'))->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewIs('admin.dashboard')
            ->assertSee('Dashboard')
            ->assertSee('Kelola Campaign')
            ->assertSee('Pantauan Bencana')
            ->assertSee('Data Donasi')
            ->assertSee('Laporan Keuangan')
            ->assertSee('Logout');

        $this->get(route('admin.campaigns.index'))->assertOk()->assertViewIs('admin.campaigns.index');
        $this->get(route('admin.disasters.index'))->assertOk()->assertViewIs('admin.disasters.index');
        $this->get(route('admin.donations.index'))->assertOk()->assertViewIs('admin.donations.index');
        $this->get(route('admin.reports.index'))->assertOk()->assertViewIs('admin.reports.index');

        $this->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'))
            ->assertSessionHas('status');

        $this->assertGuest();

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }

    public function test_non_admin_user_cannot_authenticate_as_admin_and_gets_403_on_admin_routes(): void
    {
        $regularUser = User::factory()->create([
            'email' => 'warga@example.com',
            'password' => 'password123',
            'is_admin' => false,
        ]);

        $this->post(route('admin.login.submit'), [
            'email' => 'warga@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->actingAs($regularUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->get(route('admin.campaigns.index'))
            ->assertForbidden();
    }

    public function test_invalid_credentials_fail_and_rate_limit_blocks_after_five_failed_attempts(): void
    {
        $this->seed(AdminSeeder::class);
        RateLimiter::clear('admin@niskala.id|127.0.0.1');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('admin.login.submit'), [
                'email' => 'admin@niskala.id',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('admin.login.submit'), [
            'email' => 'admin@niskala.id',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_top_bar_is_only_visible_to_authenticated_admins_on_public_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $regularUser = User::factory()->create(['is_admin' => false]);

        // Guest should not see the admin bar
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Anda sedang melihat situs publik sebagai Admin')
            ->assertDontSee('Kembali ke Dashboard');

        // Authenticated non-admin should not see the admin bar
        $this->actingAs($regularUser)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Anda sedang melihat situs publik sebagai Admin')
            ->assertDontSee('Kembali ke Dashboard');

        // Authenticated admin sees the top bar with dashboard link across public pages
        foreach ([route('home'), route('disasters.index'), route('campaigns.index')] as $publicUrl) {
            $this->actingAs($admin)
                ->get($publicUrl)
                ->assertOk()
                ->assertSee('Anda sedang melihat situs publik sebagai Admin')
                ->assertSee('Kembali ke Dashboard')
                ->assertSee('href="'.route('admin.dashboard').'"', false);
        }
    }
}
