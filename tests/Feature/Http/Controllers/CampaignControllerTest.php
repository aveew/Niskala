<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Campaign;
use App\Models\Donation;
use Database\Seeders\CampaignSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CampaignControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_campaigns_index_renders_campaign_index_view_with_only_active_campaigns(): void
    {
        $active = Campaign::query()->create([
            'title' => 'Bantuan Banjir Demak',
            'slug' => 'bantuan-banjir-demak',
            'description' => 'Logistik warga terdampak banjir.',
            'target_amount' => 100000000,
            'current_amount' => 45000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        Campaign::query()->create([
            'title' => 'Campaign Internal Draft',
            'slug' => 'campaign-internal-draft',
            'description' => 'Tidak boleh muncul di publik.',
            'target_amount' => 50000000,
            'status' => Campaign::STATUS_DRAFT,
        ]);

        $response = $this->get(route('campaigns.index'));

        $response->assertOk()
            ->assertViewIs('campaign.index')
            ->assertSee('Bantuan Banjir Demak')
            ->assertDontSee('Campaign Internal Draft')
            ->assertSee('45% tercapai')
            ->assertSee('href="'.route('campaigns.show', $active).'"', false)
            ->assertSee('name="q"', false)
            ->assertSee('bg-neon-lime', false)
            ->assertSee('bg-surface-card', false);
    }

    public function test_campaigns_index_filters_by_search_query_case_insensitively_without_leaking_drafts(): void
    {
        Campaign::query()->create([
            'title' => 'Pemulihan Erupsi Semeru',
            'slug' => 'pemulihan-erupsi-semeru',
            'description' => 'Distribusi masker dan selimut.',
            'target_amount' => 150000000,
            'current_amount' => 50000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        Campaign::query()->create([
            'title' => 'Dapur Umum Lumajang',
            'slug' => 'dapur-umum-lumajang',
            'description' => 'Makanan siap saji untuk pengungsi lereng Semeru.',
            'target_amount' => 80000000,
            'current_amount' => 20000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        Campaign::query()->create([
            'title' => 'Bantuan Banjir Demak',
            'slug' => 'bantuan-banjir-demak',
            'description' => 'Evakuasi warga banjir.',
            'target_amount' => 100000000,
            'current_amount' => 10000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        Campaign::query()->create([
            'title' => 'Draft Rahasia Semeru',
            'slug' => 'draft-rahasia-semeru',
            'description' => 'Draft tidak boleh tampil.',
            'target_amount' => 50000000,
            'status' => Campaign::STATUS_DRAFT,
        ]);

        $response = $this->get(route('campaigns.index', ['q' => 'SEMERU']));

        $response->assertOk()
            ->assertSee('Pemulihan Erupsi Semeru')
            ->assertSee('Dapur Umum Lumajang')
            ->assertDontSee('Bantuan Banjir Demak')
            ->assertDontSee('Draft Rahasia Semeru');
    }

    public function test_campaigns_index_filters_by_public_status_and_blocks_draft_status_filter(): void
    {
        Campaign::query()->create([
            'title' => 'Campaign Aktif Banjir',
            'slug' => 'campaign-aktif-banjir',
            'description' => 'Sedang berjalan.',
            'target_amount' => 100000000,
            'current_amount' => 40000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        Campaign::query()->create([
            'title' => 'Campaign Selesai Gempa',
            'slug' => 'campaign-selesai-gempa',
            'description' => 'Dana telah tersalurkan.',
            'target_amount' => 100000000,
            'current_amount' => 100000000,
            'status' => Campaign::STATUS_COMPLETED,
        ]);

        Campaign::query()->create([
            'title' => 'Campaign Draft Internal',
            'slug' => 'campaign-draft-internal',
            'description' => 'Belum dipublikasikan.',
            'target_amount' => 50000000,
            'status' => Campaign::STATUS_DRAFT,
        ]);

        $this->get(route('campaigns.index', ['status' => Campaign::STATUS_COMPLETED]))
            ->assertOk()
            ->assertSee('Campaign Selesai Gempa')
            ->assertDontSee('Campaign Aktif Banjir')
            ->assertDontSee('Campaign Draft Internal');

        $this->get(route('campaigns.index', ['status' => 'all']))
            ->assertOk()
            ->assertSee('Campaign Aktif Banjir')
            ->assertSee('Campaign Selesai Gempa')
            ->assertDontSee('Campaign Draft Internal');

        $this->get(route('campaigns.index', ['status' => Campaign::STATUS_DRAFT]))
            ->assertOk()
            ->assertSee('Campaign Aktif Banjir')
            ->assertDontSee('Campaign Selesai Gempa')
            ->assertDontSee('Campaign Draft Internal');
    }

    public function test_campaign_show_displays_details_needs_breakdown_masked_paid_donors_and_sticky_midtrans_form(): void
    {
        config()->set('services.midtrans.client_key', 'SB-Mid-client-detail-key');
        config()->set('services.midtrans.is_production', false);

        $campaign = Campaign::query()->create([
            'title' => 'Bantuan Gempa Cianjur',
            'slug' => 'bantuan-gempa-cianjur',
            'description' => 'Bantuan tenda keluarga dan obat-obatan lengkap.',
            'target_amount' => 200000000,
            'current_amount' => 100000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $campaign->donations()->create([
            'donor_email' => 'rafly.firdaus@gmail.com',
            'amount' => 150000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);

        $campaign->donations()->create([
            'donor_email' => 'ab@example.com',
            'amount' => 50000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);

        $campaign->donations()->create([
            'donor_email' => 'unpaid.user@gmail.com',
            'amount' => 75000,
            'status_pembayaran' => Donation::STATUS_PENDING,
        ]);

        $response = $this->get(route('campaigns.show', $campaign));

        $response->assertOk()
            ->assertViewIs('campaign.show')
            ->assertSee('Bantuan Gempa Cianjur')
            ->assertSee('Bantuan tenda keluarga dan obat-obatan lengkap.')
            ->assertSee('Rincian Kebutuhan Dana')
            ->assertSee('Sisa Kebutuhan Dana')
            ->assertSee('Rp 100.000.000')
            ->assertSee('50% tercapai')
            ->assertSee('2 donasi terverifikasi')
            ->assertSee('raf***@gmail.com')
            ->assertSee('a***@example.com')
            ->assertDontSee('rafly.firdaus@gmail.com')
            ->assertDontSee('ab@example.com')
            ->assertDontSee('unp***@gmail.com')
            ->assertSee('lg:sticky', false)
            ->assertSee('action="'.route('donations.store').'"', false)
            ->assertSee('name="donor_email"', false)
            ->assertSee('type="hidden" name="amount"', false)
            ->assertSee('data-direct-preset="50000"', false)
            ->assertSee('window.snap.pay', false)
            ->assertSee('https://app.sandbox.midtrans.com/snap/snap.js', false)
            ->assertSee('data-client-key="SB-Mid-client-detail-key"', false);
    }

    public function test_campaign_show_displays_completed_campaign_as_read_only_without_donation_form(): void
    {
        config()->set('services.midtrans.client_key', 'SB-Mid-client-detail-key');

        $completed = Campaign::query()->create([
            'title' => 'Rekonstruksi Sekolah Terdampak Gempa',
            'slug' => 'rekonstruksi-sekolah-terdampak-gempa',
            'description' => 'Program pembangunan ruang kelas darurat telah selesai.',
            'target_amount' => 100000000,
            'current_amount' => 100000000,
            'status' => Campaign::STATUS_COMPLETED,
        ]);

        $this->get(route('campaigns.show', $completed))
            ->assertOk()
            ->assertSee('Rekonstruksi Sekolah Terdampak Gempa')
            ->assertSee('Penggalangan Dana Selesai')
            ->assertSee('Target kebutuhan telah terpenuhi')
            ->assertDontSee('id="direct-donation-form"', false)
            ->assertDontSee('snap/snap.js', false);
    }

    public function test_campaign_show_returns_404_for_draft_campaign(): void
    {
        $draft = Campaign::query()->create([
            'title' => 'Campaign Draft Rahasia',
            'slug' => 'campaign-draft-rahasia',
            'description' => 'Belum aktif.',
            'target_amount' => 50000000,
            'status' => Campaign::STATUS_DRAFT,
        ]);

        $this->get(route('campaigns.show', $draft))->assertNotFound();
    }

    public function test_campaign_seeder_populates_three_active_campaigns_idempotently_and_renders_on_campaign_index(): void
    {
        $this->seed(CampaignSeeder::class);
        $this->seed(CampaignSeeder::class);

        $this->assertDatabaseCount('campaigns', 3);

        $response = $this->get(route('campaigns.index'));

        $response->assertOk()
            ->assertSee('Bantuan Darurat Banjir Jabodetabek')
            ->assertSee('Pemulihan &amp; Logistik Korban Erupsi Semeru', false)
            ->assertSee('Tanggap Darurat &amp; Hunian Sementara Gempa Cianjur', false);
    }
}
