<?php

namespace Tests\Feature;

use App\Mail\DonationApprovedMail;
use App\Models\Campaign;
use App\Models\DisasterEvent;
use App\Models\Donation;
use App\Models\User;
use App\Services\DisasterApiService;
use Database\Seeders\DummyDonationChartSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_dashboard_displays_monthly_yearly_income_paid_donors_active_campaigns_and_latest_five_transactions(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = User::factory()->admin()->create();

        $activeCampaign = Campaign::query()->create([
            'title' => 'Bantuan Banjir Demak',
            'slug' => 'bantuan-banjir-demak',
            'description' => 'Logistik darurat.',
            'target_amount' => 100000000,
            'current_amount' => 350000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        Campaign::query()->create([
            'title' => 'Campaign Ditutup',
            'slug' => 'campaign-ditutup',
            'description' => 'Selesai.',
            'target_amount' => 50000000,
            'status' => Campaign::STATUS_CLOSED,
        ]);

        // Last year paid donation (excluded from yearly & monthly income, included in total paid donors)
        $lastYearDonation = Donation::query()->create([
            'campaign_id' => $activeCampaign->id,
            'donor_email' => 'oldest.2025@example.com',
            'amount' => 500000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);
        $lastYearDonation->forceFill(['created_at' => '2025-11-15 10:00:00'])->saveQuietly();

        // Earlier this year (Oct 2026) paid donation (included in yearly, excluded from monthly)
        $octoberDonation = Donation::query()->create([
            'campaign_id' => $activeCampaign->id,
            'donor_email' => 'october@example.com',
            'amount' => 200000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);
        $octoberDonation->forceFill(['created_at' => '2026-10-10 10:00:00'])->saveQuietly();

        // This month paid donations (Rp 150.000 + Rp 100.000 = Rp 250.000)
        $decPaid1 = Donation::query()->create([
            'campaign_id' => $activeCampaign->id,
            'donor_email' => 'dec1@example.com',
            'amount' => 150000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);
        $decPaid1->forceFill(['created_at' => '2026-12-01 08:00:00'])->saveQuietly();

        $decPaid2 = Donation::query()->create([
            'campaign_id' => $activeCampaign->id,
            'donor_email' => 'dec2@example.com',
            'amount' => 100000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);
        $decPaid2->forceFill(['created_at' => '2026-12-02 09:00:00'])->saveQuietly();

        // Pending donation this month (excluded from income & paid count, shown in latest 5)
        $decPending1 = Donation::query()->create([
            'campaign_id' => $activeCampaign->id,
            'donor_email' => 'pending1@example.com',
            'amount' => 75000,
            'status_pembayaran' => Donation::STATUS_PENDING,
        ]);
        $decPending1->forceFill(['created_at' => '2026-12-03 10:00:00'])->saveQuietly();

        $decPending2 = Donation::query()->create([
            'campaign_id' => $activeCampaign->id,
            'donor_email' => 'pending2@example.com',
            'amount' => 50000,
            'status_pembayaran' => Donation::STATUS_PENDING,
        ]);
        $decPending2->forceFill(['created_at' => '2026-12-03 11:00:00'])->saveQuietly();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertRedirect(route('admin.dashboard'));

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewIs('admin.dashboard')
            ->assertViewHas('monthlyIncome', 250000.0)
            ->assertViewHas('yearlyIncome', 450000.0)
            ->assertViewHas('paidDonationsCount', 4)
            ->assertViewHas('activeCampaignCount', 1)
            ->assertViewHas('chartAnalytics', function (array $analytics): bool {
                return isset($analytics['week'], $analytics['month'], $analytics['year'])
                    && ! isset($analytics['month']['conversion'])
                    && $analytics['month']['income']['current_total'] === 450000.0
                    && $analytics['month']['income']['previous_total'] === 500000.0
                    && $analytics['month']['income']['growth_percent'] === -10
                    && $analytics['month']['donors']['total_transactions'] === 3
                    && $analytics['month']['donors']['total_unique_donors'] === 3;
            })
            ->assertSee('Rp 250.000')
            ->assertSee('Rp 450.000')
            ->assertSee('apexcharts.min.js', false)
            ->assertDontSee('Tren Konversi')
            ->assertDontSee('Tingkat Konversi')
            ->assertDontSee('id="chart-conversion-spline"', false)
            ->assertSee('id="chart-income-grouped"', false)
            ->assertSee('id="chart-donors-grouped"', false)
            ->assertSee('data-chart-tabs="income"', false)
            ->assertSee('data-chart-tabs="donors"', false)
            ->assertSee('#CCF348', false)
            ->assertSee('#BAC3FF', false)
            ->assertSee('#FFFFFF', false)
            ->assertSee('href="'.route('admin.reports.export').'"', false)
            ->assertSee('pending2@example.com')
            ->assertSee('pending1@example.com')
            ->assertSee('dec2@example.com')
            ->assertSee('dec1@example.com')
            ->assertSee('october@example.com')
            ->assertDontSee('oldest.2025@example.com');
    }

    public function test_admin_can_perform_full_campaign_crud_and_status_toggle(): void
    {
        $admin = User::factory()->admin()->create();

        // Create view
        $this->actingAs($admin)
            ->get(route('admin.campaigns.create'))
            ->assertOk()
            ->assertViewIs('admin.campaigns.create');

        // Store first campaign
        $this->actingAs($admin)
            ->post(route('admin.campaigns.store'), [
                'title' => 'Bantuan Darurat Banjir Bandang',
                'description' => 'Pengadaan makanan siap saji dan air bersih.',
                'target_amount' => 150000000,
                'status' => Campaign::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('admin.campaigns.index'))
            ->assertSessionHas('status');

        // Store duplicate title generates unique suffixed slug
        $this->actingAs($admin)
            ->post(route('admin.campaigns.store'), [
                'title' => 'Bantuan Darurat Banjir Bandang',
                'description' => 'Tahap kedua distribusi logistik.',
                'target_amount' => 200000000,
                'status' => Campaign::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('admin.campaigns.index'));

        $campaign = Campaign::query()->where('slug', 'bantuan-darurat-banjir-bandang')->firstOrFail();
        $secondCampaign = Campaign::query()->where('slug', 'bantuan-darurat-banjir-bandang-2')->firstOrFail();

        // Edit view & Update
        $this->actingAs($admin)
            ->get(route('admin.campaigns.edit', $campaign))
            ->assertOk()
            ->assertViewIs('admin.campaigns.edit');

        $this->actingAs($admin)
            ->put(route('admin.campaigns.update', $campaign), [
                'title' => 'Bantuan Darurat Banjir Bandang (Update)',
                'description' => 'Deskripsi terbaru kebutuhan obat-obatan.',
                'target_amount' => 250000000,
                'status' => Campaign::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('admin.campaigns.index'))
            ->assertSessionHas('status');

        $campaign->refresh();
        $this->assertSame('Bantuan Darurat Banjir Bandang (Update)', $campaign->title);
        $this->assertSame('250000000.00', $campaign->target_amount);
        $this->assertSame('bantuan-darurat-banjir-bandang', $campaign->slug);

        // Toggle active -> closed -> active
        $this->actingAs($admin)
            ->patch(route('admin.campaigns.status', $campaign), [
                'status' => Campaign::STATUS_CLOSED,
            ])
            ->assertRedirect(route('admin.campaigns.index'));

        $this->assertSame(Campaign::STATUS_CLOSED, $campaign->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.campaigns.status', $campaign), [
                'status' => Campaign::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('admin.campaigns.index'));

        $this->assertSame(Campaign::STATUS_ACTIVE, $campaign->fresh()->status);

        // Delete campaign
        $this->actingAs($admin)
            ->delete(route('admin.campaigns.destroy', $secondCampaign))
            ->assertRedirect(route('admin.campaigns.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('campaigns', ['id' => $secondCampaign->id]);
        $this->assertDatabaseCount('campaigns', 1);
    }

    public function test_admin_can_sync_disaster_apis_manually_add_manual_event_and_delete_event(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = User::factory()->admin()->create();

        $gdacsRss = <<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<rss version="2.0"
     xmlns:geo="http://www.w3.org/2003/01/geo/wgs84_pos#"
     xmlns:gdacs="http://www.gdacs.org">
    <channel>
        <item>
            <title>M 6.0 Earthquake in Japan</title>
            <description>Earthquake detected off Honshu coast.</description>
            <link>https://www.gdacs.org/report.aspx?eventid=1559999&amp;eventtype=EQ</link>
            <geo:lat>35.68</geo:lat>
            <geo:long>139.69</geo:long>
            <gdacs:eventtype>EQ</gdacs:eventtype>
            <gdacs:eventid>1559999</gdacs:eventid>
            <gdacs:alertlevel>Orange</gdacs:alertlevel>
            <gdacs:country>Japan</gdacs:country>
            <gdacs:fromdate>Wed, 02 Dec 2026 08:00:00 GMT</gdacs:fromdate>
        </item>
    </channel>
</rss>
XML;

        Http::preventStrayRequests();
        Http::fake([
            'https://data.petabencana.id/reports?timeperiod=604800&geoformat=geojson' => Http::response([
                'statusCode' => 200,
                'result' => [
                    'type' => 'FeatureCollection',
                    'features' => [
                        [
                            'type' => 'Feature',
                            'geometry' => [
                                'type' => 'Point',
                                'coordinates' => [106.8456, -6.2088],
                            ],
                            'properties' => [
                                'pkey' => '90123',
                                'disaster_type' => 'flood',
                                'created_at' => '2026-12-02T09:00:00Z',
                                'tags' => ['instance_region_code' => 'ID-JK'],
                            ],
                        ],
                    ],
                ],
            ]),
            'https://www.gdacs.org/xml/rss.xml' => Http::response($gdacsRss, 200, ['Content-Type' => 'application/xml']),
        ]);

        // Manual sync button triggers disaster:fetch
        $this->actingAs($admin)
            ->post(route('admin.disasters.sync'))
            ->assertRedirect(route('admin.disasters.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseCount('disaster_events', 2);
        $this->assertDatabaseHas('disaster_events', ['external_id' => 'pb_90123']);
        $this->assertDatabaseHas('disaster_events', ['external_id' => 'gdacs_EQ_1559999']);

        // Add manual emergency disaster
        $this->actingAs($admin)
            ->get(route('admin.disasters.create'))
            ->assertOk()
            ->assertViewIs('admin.disasters.create');

        $this->actingAs($admin)
            ->post(route('admin.disasters.store'), [
                'nama_bencana' => 'Tanah Longsor Darurat Garut',
                'lokasi' => 'Garut, Jawa Barat',
                'sumber_api' => DisasterApiService::SOURCE_MANUAL,
                'koordinat_lat' => -7.2279,
                'koordinat_lng' => 107.9087,
                'waktu_kejadian' => '2026-12-03T15:30',
            ])
            ->assertRedirect(route('admin.disasters.index'))
            ->assertSessionHas('status');

        $manualEvent = DisasterEvent::query()
            ->where('nama_bencana', 'Tanah Longsor Darurat Garut')
            ->firstOrFail();

        $this->assertSame(DisasterApiService::SOURCE_MANUAL, $manualEvent->sumber_api);

        // Manual event shows up on admin index and public /bencana as Nasional
        $this->actingAs($admin)
            ->get(route('admin.disasters.index'))
            ->assertOk()
            ->assertSee('Tanah Longsor Darurat Garut')
            ->assertSee('Sinkronkan API Sekarang');

        $this->get(route('disasters.index'))
            ->assertOk()
            ->assertSee('Tanah Longsor Darurat Garut')
            ->assertSee('Manual Admin');

        // Delete manual disaster
        $this->actingAs($admin)
            ->delete(route('admin.disasters.destroy', $manualEvent))
            ->assertRedirect(route('admin.disasters.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('disaster_events', ['id' => $manualEvent->id]);
    }

    public function test_admin_can_filter_donations_by_status_and_mark_pending_donation_as_paid_idempotently(): void
    {
        Mail::fake();
        $admin = User::factory()->admin()->create();

        $campaign = Campaign::query()->create([
            'title' => 'Bantuan Gempa Cianjur',
            'slug' => 'bantuan-gempa-cianjur',
            'description' => 'Tenda darurat.',
            'target_amount' => 100000000,
            'current_amount' => 50000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $paidDonation = Donation::query()->create([
            'campaign_id' => $campaign->id,
            'donor_email' => 'lunas@example.com',
            'amount' => 50000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);

        $pendingDonation = Donation::query()->create([
            'campaign_id' => $campaign->id,
            'donor_email' => 'menunggu@example.com',
            'amount' => 125000,
            'status_pembayaran' => Donation::STATUS_PENDING,
        ]);

        // Filter: All
        $this->actingAs($admin)
            ->get(route('admin.donations.index'))
            ->assertOk()
            ->assertSee('lunas@example.com')
            ->assertSee('menunggu@example.com');

        // Filter: Paid
        $this->actingAs($admin)
            ->get(route('admin.donations.index', ['status' => Donation::STATUS_PAID]))
            ->assertOk()
            ->assertSee('lunas@example.com')
            ->assertDontSee('menunggu@example.com');

        // Filter: Pending
        $this->actingAs($admin)
            ->get(route('admin.donations.index', ['status' => Donation::STATUS_PENDING]))
            ->assertOk()
            ->assertSee('menunggu@example.com')
            ->assertDontSee('lunas@example.com');

        // Mark pending donation as paid -> updates status, increments campaign.current_amount atomically, and emails donor
        $this->actingAs($admin)
            ->from(route('admin.donations.index'))
            ->patch(route('admin.donations.mark-paid', $pendingDonation))
            ->assertRedirect(route('admin.donations.index'))
            ->assertSessionHas(
                'status',
                'Donasi '.$pendingDonation->fresh()->receipt_token.' berhasil ditandai sebagai paid, saldo campaign diperbarui, dan notifikasi telah dikirim ke menunggu@example.com',
            );

        $this->assertSame(Donation::STATUS_PAID, $pendingDonation->fresh()->status_pembayaran);
        $this->assertSame('175000.00', $campaign->fresh()->current_amount);

        Mail::assertSentCount(1);
        Mail::assertSent(
            DonationApprovedMail::class,
            fn (DonationApprovedMail $mail): bool => $mail->hasTo('menunggu@example.com')
                && $mail->donation->is($pendingDonation),
        );

        // Second mark-paid call is idempotent -> does NOT double-increment current_amount or resend email
        $this->actingAs($admin)
            ->from(route('admin.donations.index'))
            ->patch(route('admin.donations.mark-paid', $pendingDonation))
            ->assertRedirect(route('admin.donations.index'))
            ->assertSessionHas('status');

        $this->assertSame('175000.00', $campaign->fresh()->current_amount);
        $this->assertSame(Donation::STATUS_PAID, $paidDonation->fresh()->status_pembayaran);
        $this->assertMatchesRegularExpression('/^\d{6}-[0-9A-Z]{4}$/', (string) $pendingDonation->fresh()->receipt_token);
        Mail::assertSentCount(1);
    }

    public function test_admin_mark_as_paid_surfaces_exact_smtp_error_while_preserving_paid_status(): void
    {
        $admin = User::factory()->admin()->create();
        $campaign = Campaign::query()->create([
            'title' => 'Bantuan Banjir SMTP Test',
            'slug' => 'bantuan-banjir-smtp-test',
            'description' => 'Pengujian penanganan error SMTP.',
            'target_amount' => 100000000,
            'current_amount' => 0,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $donation = Donation::query()->create([
            'campaign_id' => $campaign->id,
            'donor_email' => 'donatur.smtp@gmail.com',
            'amount' => 85000,
            'status_pembayaran' => Donation::STATUS_PENDING,
        ]);

        Mail::shouldReceive('to')
            ->once()
            ->with('donatur.smtp@gmail.com')
            ->andThrow(new RuntimeException('Failed to authenticate on SMTP server with username'));

        $this->actingAs($admin)
            ->from(route('admin.donations.index'))
            ->patch(route('admin.donations.mark-paid', $donation))
            ->assertRedirect(route('admin.donations.index'))
            ->assertSessionHas('status')
            ->assertSessionHas(
                'error',
                'Gagal mengirim email bukti donasi ke donatur.smtp@gmail.com: Failed to authenticate on SMTP server with username',
            );

        $this->assertSame(Donation::STATUS_PAID, $donation->fresh()->status_pembayaran);
        $this->assertSame('85000.00', $campaign->fresh()->current_amount);
    }

    public function test_non_admin_cannot_access_or_mutate_any_admin_management_routes(): void
    {
        $regularUser = User::factory()->create(['is_admin' => false]);
        $campaign = Campaign::query()->create([
            'title' => 'Campaign Terlindungi',
            'slug' => 'campaign-terlindungi',
            'description' => 'Hanya admin.',
            'target_amount' => 100000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);
        $donation = Donation::query()->create([
            'campaign_id' => $campaign->id,
            'donor_email' => 'donatur@example.com',
            'amount' => 50000,
            'status_pembayaran' => Donation::STATUS_PENDING,
        ]);

        $this->actingAs($regularUser)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($regularUser)->post(route('admin.campaigns.store'), [])->assertForbidden();
        $this->actingAs($regularUser)->patch(route('admin.campaigns.status', $campaign), ['status' => Campaign::STATUS_CLOSED])->assertForbidden();
        $this->actingAs($regularUser)->delete(route('admin.campaigns.destroy', $campaign))->assertForbidden();
        $this->actingAs($regularUser)->post(route('admin.disasters.sync'))->assertForbidden();
        $this->actingAs($regularUser)->patch(route('admin.donations.mark-paid', $donation))->assertForbidden();

        $this->assertSame(Donation::STATUS_PENDING, $donation->fresh()->status_pembayaran);
        $this->assertSame(Campaign::STATUS_ACTIVE, $campaign->fresh()->status);
    }

    public function test_dummy_donation_chart_seeder_seeds_forty_donations_across_2026_idempotently(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = User::factory()->admin()->create();

        $this->seed(DummyDonationChartSeeder::class);
        $this->seed(DummyDonationChartSeeder::class);

        $this->assertDatabaseCount('donations', 40);
        $this->assertSame(31, Donation::query()->where('status_pembayaran', Donation::STATUS_PAID)->count());
        $this->assertSame(9, Donation::query()->where('status_pembayaran', Donation::STATUS_PENDING)->count());

        $seededMonths = Donation::query()
            ->pluck('created_at')
            ->map(fn ($date): string => $date->copy()->timezone('Asia/Jakarta')->format('Y-m'))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $this->assertSame([
            '2026-01', '2026-02', '2026-03', '2026-04', '2026-05', '2026-06',
            '2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12',
        ], $seededMonths);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('paidDonationsCount', 31);
    }
}
