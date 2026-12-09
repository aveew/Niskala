<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class NiskalaCoreTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['/'])]
    #[TestWith(['/bencana'])]
    #[TestWith(['/campaign'])]
    public function test_public_pages_return_200_ok(string $uri): void
    {
        $response = $this->get($uri);

        $response->assertOk();
    }

    public function test_guest_checkout_returns_422_when_donor_email_is_invalid(): void
    {
        $campaign = $this->createActiveCampaign();

        $response = $this->postJson('/donate', [
            'campaign_id' => $campaign->id,
            'donor_email' => 'bukan-email-valid',
            'amount' => 50000,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['donor_email']);

        $this->assertDatabaseCount('donations', 0);
    }

    #[TestWith([9999])]
    #[TestWith([0])]
    #[TestWith([-5000])]
    public function test_guest_checkout_returns_422_when_amount_is_below_minimum(int $amount): void
    {
        $campaign = $this->createActiveCampaign();

        $response = $this->postJson('/donate', [
            'campaign_id' => $campaign->id,
            'donor_email' => 'donatur@example.com',
            'amount' => $amount,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);

        $this->assertDatabaseCount('donations', 0);
    }

    public function test_guest_accessing_admin_dashboard_is_redirected_to_admin_login(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect(route('admin.login'));
    }

    public function test_authenticated_admin_user_can_access_admin_dashboard_with_200_ok(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();
    }

    private function createActiveCampaign(): Campaign
    {
        return Campaign::query()->create([
            'title' => 'Bantuan Darurat Gempa',
            'slug' => 'bantuan-darurat-gempa',
            'description' => 'Bantuan logistik dan kebutuhan medis darurat.',
            'target_amount' => 10000000,
            'current_amount' => 0,
            'status' => Campaign::STATUS_ACTIVE,
        ]);
    }
}
