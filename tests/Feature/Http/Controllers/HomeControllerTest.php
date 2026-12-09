<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Campaign;
use App\Models\DisasterEvent;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_home_page_is_a_pure_landing_page_with_real_time_stats_steps_and_feature_gateways(): void
    {
        $this->travelTo('2026-12-03 12:00:00');

        Campaign::query()->create([
            'title' => 'Campaign Aktif 1',
            'slug' => 'campaign-aktif-1',
            'description' => 'Deskripsi campaign aktif.',
            'target_amount' => 100000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        Campaign::query()->create([
            'title' => 'Campaign Draft',
            'slug' => 'campaign-draft',
            'description' => 'Belum dipublikasikan.',
            'target_amount' => 50000000,
            'status' => Campaign::STATUS_DRAFT,
        ]);

        DisasterEvent::query()->create([
            'sumber_api' => 'petabencana',
            'nama_bencana' => 'Banjir Dalam 7 Hari',
            'lokasi' => 'Jakarta',
            'koordinat_lat' => -6.20000000,
            'koordinat_lng' => 106.80000000,
            'waktu_kejadian' => '2026-12-01 10:00:00',
        ]);

        DisasterEvent::query()->create([
            'sumber_api' => 'gdacs',
            'nama_bencana' => 'Gempa Lama 10 Hari',
            'lokasi' => 'Japan',
            'koordinat_lat' => 35.67619200,
            'koordinat_lng' => 139.65031100,
            'waktu_kejadian' => '2026-11-23 10:00:00',
        ]);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertViewIs('welcome')
            ->assertViewHas('recentDisasterCount', 1)
            ->assertViewHas('activeCampaignCount', 1)
            ->assertViewMissing('disasterEvents')
            ->assertViewMissing('campaigns')
            ->assertSee('niskala-grid-bg', false)
            ->assertSee('1 Bencana Aktif')
            ->assertSee('1 Campaign Donasi')
            ->assertDontSee('12 Bencana Aktif')
            ->assertDontSee('8 Campaign Donasi')
            ->assertSee('BANTU')
            ->assertSee('SESAMA')
            ->assertSee('HARI INI')
            ->assertSee('Pantau Bencana Real-time')
            ->assertSee('Pilih Campaign')
            ->assertSee('Donasi Cepat Tanpa Login (via Gmail)')
            ->assertSee('Buka Peta Bencana')
            ->assertSee('Lihat Campaign')
            ->assertSee('Donasi via Gmail')
            ->assertSee('href="'.route('disasters.index').'"', false)
            ->assertSee('href="'.route('campaigns.index').'"', false)
            ->assertDontSee('Campaign Aktif 1')
            ->assertDontSee('Banjir Dalam 7 Hari');
    }
}
