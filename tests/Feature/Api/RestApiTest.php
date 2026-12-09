<?php

namespace Tests\Feature\Api;

use App\Models\Campaign;
use App\Models\DisasterEvent;
use App\Models\Donation;
use App\Models\User;
use App\Services\DisasterApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RestApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_via_api_and_receive_sanctum_token(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@niskala.id',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'admin@niskala.id',
            'password' => 'secret123',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'is_admin']])
            ->assertJsonPath('user.id', $admin->id)
            ->assertJsonPath('user.is_admin', true);

        $token = (string) $response->json('token');

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $admin->id)
            ->assertJsonPath('email', 'admin@niskala.id');
    }

    public function test_login_returns_401_for_non_admin_or_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'user@niskala.id',
            'password' => Hash::make('secret123'),
            'is_admin' => false,
        ]);

        $this->postJson('/api/login', [
            'email' => 'user@niskala.id',
            'password' => 'secret123',
        ])->assertUnauthorized();

        $this->postJson('/api/login', [
            'email' => 'user@niskala.id',
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    public function test_admin_can_logout_and_revoke_current_access_token(): void
    {
        $admin = User::factory()->admin()->create();
        $token = $admin->createToken('test-token')->plainTextToken;

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_public_campaigns_endpoints_return_200_and_404_for_missing_campaign(): void
    {
        $activeCampaign = Campaign::query()->create([
            'title' => 'Bantuan Banjir Aktif',
            'slug' => 'bantuan-banjir-aktif',
            'description' => 'Kampanye aktif untuk pengujian.',
            'target_amount' => 10000000,
            'current_amount' => 0,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        Campaign::query()->create([
            'title' => 'Draft Tersembunyi',
            'slug' => 'draft-tersembunyi',
            'description' => 'Tidak tampil di daftar publik.',
            'target_amount' => 5000000,
            'current_amount' => 0,
            'status' => Campaign::STATUS_DRAFT,
        ]);

        $this->getJson('/api/campaigns')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeCampaign->id);

        $this->getJson('/api/campaigns/'.$activeCampaign->id)
            ->assertOk()
            ->assertJsonPath('data.id', $activeCampaign->id);

        $this->getJson('/api/campaigns/999999')
            ->assertNotFound();
    }

    public function test_public_disasters_endpoint_returns_last_7_days_and_filters_by_source(): void
    {
        DisasterEvent::query()->create([
            'sumber_api' => DisasterApiService::SOURCE_PETABENCANA,
            'external_id' => 'pb-recent-1',
            'nama_bencana' => 'Banjir Jakarta',
            'lokasi' => 'DKI Jakarta',
            'koordinat_lat' => -6.2,
            'koordinat_lng' => 106.8,
            'waktu_kejadian' => now()->subDays(2),
        ]);

        DisasterEvent::query()->create([
            'sumber_api' => DisasterApiService::SOURCE_GDACS,
            'external_id' => 'gdacs-recent-1',
            'nama_bencana' => 'Gempa Bumi M6.1',
            'lokasi' => 'Jepang',
            'koordinat_lat' => 35.6,
            'koordinat_lng' => 139.7,
            'waktu_kejadian' => now()->subDay(),
        ]);

        DisasterEvent::query()->create([
            'sumber_api' => DisasterApiService::SOURCE_PETABENCANA,
            'external_id' => 'pb-old-1',
            'nama_bencana' => 'Banjir Lama',
            'lokasi' => 'Bandung',
            'koordinat_lat' => -6.9,
            'koordinat_lng' => 107.6,
            'waktu_kejadian' => now()->subDays(10),
        ]);

        $this->getJson('/api/disasters')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/disasters?source=petabencana')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.external_id', 'pb-recent-1');

        $this->getJson('/api/disasters?source=gdacs')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.external_id', 'gdacs-recent-1');
    }

    public function test_protected_admin_api_endpoints_require_sanctum_admin_auth(): void
    {
        $this->postJson('/api/campaigns', [])->assertUnauthorized();
        $this->getJson('/api/admin/donations')->assertUnauthorized();

        $nonAdmin = User::factory()->create(['is_admin' => false]);
        Sanctum::actingAs($nonAdmin);

        $this->postJson('/api/campaigns', [
            'title' => 'Tidak Diizinkan',
            'description' => 'User biasa.',
            'target_amount' => 1000000,
            'status' => Campaign::STATUS_ACTIVE,
        ])->assertForbidden();

        $this->getJson('/api/admin/donations')->assertForbidden();
    }

    public function test_authenticated_admin_can_crud_campaigns_and_list_donations_via_api(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->postJson('/api/campaigns', [
            'title' => '',
            'description' => '',
            'target_amount' => 5000,
            'status' => 'invalid',
        ])->assertUnprocessable();

        $createResponse = $this->postJson('/api/campaigns', [
            'title' => 'Bantuan Erupsi API',
            'description' => 'Kampanye dibuat lewat API.',
            'target_amount' => 25000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.title', 'Bantuan Erupsi API');

        $campaignId = (int) $createResponse->json('data.id');

        $this->putJson('/api/campaigns/'.$campaignId, [
            'title' => 'Bantuan Erupsi API Diperbarui',
            'description' => 'Deskripsi diperbarui.',
            'target_amount' => 30000000,
            'status' => Campaign::STATUS_CLOSED,
        ])->assertOk()
            ->assertJsonPath('data.title', 'Bantuan Erupsi API Diperbarui')
            ->assertJsonPath('data.status', Campaign::STATUS_CLOSED);

        Donation::query()->create([
            'campaign_id' => $campaignId,
            'donor_email' => 'donatur@example.com',
            'amount' => 150000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);

        $this->getJson('/api/admin/donations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.donor_email', 'donatur@example.com');

        $this->deleteJson('/api/campaigns/'.$campaignId)
            ->assertOk();

        $this->assertDatabaseMissing('campaigns', ['id' => $campaignId]);
        $this->deleteJson('/api/campaigns/'.$campaignId)->assertNotFound();
    }
}
