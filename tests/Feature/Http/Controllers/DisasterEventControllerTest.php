<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\DisasterEvent;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DisasterEventControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_bencana_page_renders_only_last_seven_days_with_mapbox_markers_filter_tabs_and_detail_modal(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        config()->set('services.mapbox.token', 'pk.test_mapbox_live_token');

        DisasterEvent::query()->create([
            'sumber_api' => 'petabencana',
            'external_id' => 'pb-9901',
            'nama_bencana' => 'Banjir Bekasi Timur',
            'lokasi' => 'Bekasi, Jawa Barat',
            'koordinat_lat' => -6.23827000,
            'koordinat_lng' => 106.97557300,
            'waktu_kejadian' => '2026-12-02 10:00:00',
            'summary' => 'Genangan air setinggi 60 cm terjadi di permukiman Bekasi Timur.',
            'severity' => 'Tinggi Air 60 cm',
            'source_url' => 'https://petabencana.id/',
        ]);

        DisasterEvent::query()->create([
            'sumber_api' => 'gdacs',
            'external_id' => 'EQ-8801',
            'nama_bencana' => 'M 6.5 Earthquake in Japan',
            'lokasi' => 'Japan',
            'koordinat_lat' => 35.67619200,
            'koordinat_lng' => 139.65031100,
            'waktu_kejadian' => '2026-12-01 09:00:00',
            'summary' => 'Orange earthquake alert detected near eastern Honshu coast.',
            'severity' => 'Orange',
            'source_url' => 'https://www.gdacs.org/report.aspx?eventid=8801&eventtype=EQ',
        ]);

        DisasterEvent::query()->create([
            'sumber_api' => 'gdacs',
            'external_id' => 'EQ-7701',
            'nama_bencana' => 'Expired Disaster 10 Days Ago',
            'lokasi' => 'Chile',
            'koordinat_lat' => -33.44889000,
            'koordinat_lng' => -70.66926500,
            'waktu_kejadian' => '2026-11-23 09:00:00',
        ]);

        $response = $this->get(route('disasters.index'));

        $response->assertOk()
            ->assertViewIs('bencana.index')
            ->assertViewHas('nationalCount', 1)
            ->assertViewHas('internationalCount', 1)
            ->assertSee('https://api.mapbox.com/mapbox-gl-js/v3.36.0/mapbox-gl.css', false)
            ->assertSee('https://api.mapbox.com/mapbox-gl-js/v3.36.0/mapbox-gl.js', false)
            ->assertSee('id="disaster-map"', false)
            ->assertSee('mapbox://styles/mapbox/outdoors-v12', false)
            ->assertDontSee('mapbox://styles/mapbox/light-v11', false)
            ->assertSee('pitch: 50', false)
            ->assertSee('bearing: -15', false)
            ->assertSee('antialias: true', false)
            ->assertSee('mapbox://mapbox.mapbox-terrain-dem-v1', false)
            ->assertSee('exaggeration: 1.5', false)
            ->assertSee("'fill-extrusion'", false)
            ->assertSee('pk.test_mapbox_live_token', false)
            ->assertSee('Banjir Bekasi Timur')
            ->assertSee('Bekasi, Jawa Barat')
            ->assertSee('M 6.5 Earthquake in Japan')
            ->assertSee('Japan')
            ->assertDontSee('Expired Disaster 10 Days Ago')
            ->assertSee('data-disaster-filter="all"', false)
            ->assertSee('data-disaster-filter="nasional"', false)
            ->assertSee('data-disaster-filter="internasional"', false)
            ->assertSee('data-disaster-scope="nasional"', false)
            ->assertSee('data-disaster-scope="internasional"', false)
            ->assertSee('Lihat Detail Bencana')
            ->assertSee('data-open-disaster-modal="0"', false)
            ->assertSee('id="disaster-detail-modal"', false)
            ->assertSee('Ringkasan Informasi')
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee('Nasional • PetaBencana.id')
            ->assertSee('Internasional • GDACS')
            ->assertSee('Tinggi Air 60 cm')
            ->assertSee('Orange')
            ->assertSee('Genangan air setinggi 60 cm terjadi di permukiman Bekasi Timur.')
            ->assertSee('Orange earthquake alert detected near eastern Honshu coast.')
            ->assertSee('Lihat Detail Lengkap di PetaBencana.id')
            ->assertSee('Lihat Laporan Lengkap di GDACS')
            ->assertSee('report.aspx?eventid=8801', false)
            ->assertSee('eventtype=EQ', false)
            ->assertSee('-6.23827', false)
            ->assertSee('106.975573', false)
            ->assertSee('35.676192', false)
            ->assertSee('139.650311', false);
    }
}
