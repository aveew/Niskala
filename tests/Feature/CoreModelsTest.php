<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\DisasterEvent;
use App\Models\Donation;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CoreModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_tables_have_expected_columns_and_no_user_relation_on_donations(): void
    {
        $this->assertTrue(Schema::hasColumns('campaigns', [
            'id',
            'title',
            'slug',
            'description',
            'target_amount',
            'current_amount',
            'status',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('donations', [
            'id',
            'campaign_id',
            'donor_email',
            'amount',
            'status_pembayaran',
            'snap_token',
            'receipt_token',
            'created_at',
            'updated_at',
        ]));
        $this->assertFalse(Schema::hasColumn('donations', 'user_id'));

        $this->assertTrue(Schema::hasColumns('disaster_events', [
            'id',
            'sumber_api',
            'external_id',
            'nama_bencana',
            'lokasi',
            'koordinat_lat',
            'koordinat_lng',
            'waktu_kejadian',
            'summary',
            'severity',
            'source_url',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_campaign_has_many_guest_donations_and_belongs_to_inverse_works(): void
    {
        $campaign = Campaign::create([
            'title' => 'Bantuan Darurat Gempa Cianjur',
            'slug' => 'bantuan-darurat-gempa-cianjur',
            'description' => 'Penggalangan dana logistik dan obat-obatan untuk warga terdampak.',
            'target_amount' => 500000000,
        ])->refresh();

        $this->assertSame('0.00', $campaign->current_amount);
        $this->assertSame('draft', $campaign->status);

        $firstDonation = $campaign->donations()->create([
            'donor_email' => 'donatur@example.com',
            'amount' => 150000.50,
            'snap_token' => 'snap-token-001',
        ])->refresh();

        $secondDonation = $campaign->donations()->create([
            'donor_email' => 'donatur@example.com',
            'amount' => 250000,
        ])->refresh();

        $this->assertInstanceOf(Donation::class, $firstDonation);
        $this->assertSame('pending', $firstDonation->status_pembayaran);
        $this->assertSame('150000.50', $firstDonation->amount);
        $this->assertNull($secondDonation->snap_token);
        $this->assertCount(2, $campaign->donations);
        $this->assertTrue($firstDonation->campaign->is($campaign));

        $campaign->delete();
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_campaign_slug_must_be_unique(): void
    {
        Campaign::create([
            'title' => 'Bantuan Banjir Demak',
            'slug' => 'bantuan-banjir-demak',
            'description' => 'Bantuan darurat banjir.',
            'target_amount' => 100000000,
        ]);

        $this->expectException(QueryException::class);

        Campaign::create([
            'title' => 'Bantuan Banjir Demak Tahap 2',
            'slug' => 'bantuan-banjir-demak',
            'description' => 'Duplikat slug harus gagal.',
            'target_amount' => 200000000,
        ]);
    }

    public function test_disaster_event_stores_high_precision_coordinates_and_datetime(): void
    {
        $event = DisasterEvent::create([
            'sumber_api' => 'BMKG',
            'nama_bencana' => 'Gempa Bumi M 5.8',
            'lokasi' => 'Kabupaten Garut, Jawa Barat',
            'koordinat_lat' => -7.22790612,
            'koordinat_lng' => 107.90869934,
            'waktu_kejadian' => '2026-12-03 14:30:00',
        ])->refresh();

        $this->assertSame('-7.22790612', $event->koordinat_lat);
        $this->assertSame('107.90869934', $event->koordinat_lng);
        $this->assertInstanceOf(CarbonInterface::class, $event->waktu_kejadian);
        $this->assertSame('2026-12-03 14:30:00', $event->waktu_kejadian->format('Y-m-d H:i:s'));
    }
}
