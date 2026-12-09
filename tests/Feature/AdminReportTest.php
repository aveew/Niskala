<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminReportTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_monthly_report_displays_only_paid_donations_for_selected_month_and_year(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = User::factory()->admin()->create();

        $campaign = Campaign::query()->create([
            'title' => 'Bantuan Darurat Banjir Demak',
            'slug' => 'bantuan-darurat-banjir-demak',
            'description' => 'Logistik darurat.',
            'target_amount' => 100000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $decPaid = Donation::query()->create([
            'campaign_id' => $campaign->id,
            'donor_email' => 'paid.dec@example.com',
            'amount' => 250000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);
        $decPaid->forceFill(['created_at' => '2026-12-02 09:30:00'])->saveQuietly();

        $decPending = Donation::query()->create([
            'campaign_id' => $campaign->id,
            'donor_email' => 'pending.dec@example.com',
            'amount' => 100000,
            'status_pembayaran' => Donation::STATUS_PENDING,
        ]);
        $decPending->forceFill(['created_at' => '2026-12-02 10:00:00'])->saveQuietly();

        $novPaid = Donation::query()->create([
            'campaign_id' => $campaign->id,
            'donor_email' => 'paid.nov@example.com',
            'amount' => 500000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);
        $novPaid->forceFill(['created_at' => '2026-11-20 08:00:00'])->saveQuietly();

        $lastYearPaid = Donation::query()->create([
            'campaign_id' => $campaign->id,
            'donor_email' => 'paid.2025@example.com',
            'amount' => 750000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);
        $lastYearPaid->forceFill(['created_at' => '2025-12-15 08:00:00'])->saveQuietly();

        $response = $this->actingAs($admin)->get(route('admin.reports.index', [
            'type' => 'monthly',
            'month' => 12,
            'year' => 2026,
        ]));

        $response->assertOk()
            ->assertViewIs('admin.reports.index')
            ->assertViewHas('totalIncome', 250000.0)
            ->assertViewHas('transactionCount', 1)
            ->assertSee('Desember 2026')
            ->assertSee((string) $decPaid->receipt_token)
            ->assertSee('paid.dec@example.com')
            ->assertSee('Rp 250.000')
            ->assertSee('Export Excel (.xlsx)')
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('LAPORAN PEMASUKAN DANA DONASI')
            ->assertSee('@media print', false)
            ->assertDontSee('pending.dec@example.com')
            ->assertDontSee('paid.nov@example.com')
            ->assertDontSee('paid.2025@example.com');
    }

    public function test_yearly_report_and_campaign_filter_compute_exact_paid_totals(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = User::factory()->admin()->create();

        $campaignA = Campaign::query()->create([
            'title' => 'Campaign Banjir Jakarta',
            'slug' => 'campaign-banjir-jakarta',
            'description' => 'Logistik banjir.',
            'target_amount' => 100000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $campaignB = Campaign::query()->create([
            'title' => 'Campaign Gempa Cianjur',
            'slug' => 'campaign-gempa-cianjur',
            'description' => 'Tenda darurat.',
            'target_amount' => 150000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $d1 = Donation::query()->create([
            'campaign_id' => $campaignA->id,
            'donor_email' => 'jakarta.feb@example.com',
            'amount' => 300000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);
        $d1->forceFill(['created_at' => '2026-02-10 05:00:00'])->saveQuietly();

        $d2 = Donation::query()->create([
            'campaign_id' => $campaignB->id,
            'donor_email' => 'cianjur.nov@example.com',
            'amount' => 450000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);
        $d2->forceFill(['created_at' => '2026-11-05 05:00:00'])->saveQuietly();

        $d3 = Donation::query()->create([
            'campaign_id' => $campaignB->id,
            'donor_email' => 'cianjur.2025@example.com',
            'amount' => 900000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);
        $d3->forceFill(['created_at' => '2025-09-01 05:00:00'])->saveQuietly();

        // Yearly (all campaigns) -> Rp 300.000 + Rp 450.000 = Rp 750.000
        $this->actingAs($admin)->get(route('admin.reports.index', [
            'type' => 'yearly',
            'year' => 2026,
        ]))
            ->assertOk()
            ->assertViewHas('totalIncome', 750000.0)
            ->assertViewHas('transactionCount', 2)
            ->assertSee('Tahun 2026')
            ->assertSee('jakarta.feb@example.com')
            ->assertSee('cianjur.nov@example.com')
            ->assertDontSee('cianjur.2025@example.com');

        // Yearly filtered to Campaign B -> Rp 450.000
        $this->actingAs($admin)->get(route('admin.reports.index', [
            'type' => 'yearly',
            'year' => 2026,
            'campaign_id' => $campaignB->id,
        ]))
            ->assertOk()
            ->assertViewHas('totalIncome', 450000.0)
            ->assertViewHas('transactionCount', 1)
            ->assertSee('cianjur.nov@example.com')
            ->assertDontSee('jakarta.feb@example.com');
    }

    public function test_export_excel_outputs_formal_corporate_xlsx_with_gray_header_unfilled_data_rows_auto_width_and_total(): void
    {
        $this->travelTo('2026-12-03 12:00:00');
        $admin = User::factory()->admin()->create();

        $campaign = Campaign::query()->create([
            'title' => '=SUM(1+1) Campaign Uji Formula',
            'slug' => 'campaign-uji-formula',
            'description' => 'Uji keamanan ekspor Excel.',
            'target_amount' => 100000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $otherCampaign = Campaign::query()->create([
            'title' => 'Campaign Lainnya',
            'slug' => 'campaign-lainnya',
            'description' => 'Tidak masuk filter.',
            'target_amount' => 100000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $matchingPaid = Donation::query()->create([
            'campaign_id' => $campaign->id,
            'donor_email' => 'donatur.excel@example.com',
            'amount' => 175000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);
        $matchingPaid->forceFill(['created_at' => '2026-12-01 03:15:00'])->saveQuietly();

        $matchingPending = Donation::query()->create([
            'campaign_id' => $campaign->id,
            'donor_email' => 'pending.excel@example.com',
            'amount' => 99000,
            'status_pembayaran' => Donation::STATUS_PENDING,
        ]);
        $matchingPending->forceFill(['created_at' => '2026-12-01 04:00:00'])->saveQuietly();

        $otherPaid = Donation::query()->create([
            'campaign_id' => $otherCampaign->id,
            'donor_email' => 'other.excel@example.com',
            'amount' => 500000,
            'status_pembayaran' => Donation::STATUS_PAID,
        ]);
        $otherPaid->forceFill(['created_at' => '2026-12-01 05:00:00'])->saveQuietly();

        $response = $this->actingAs($admin)->get(route('admin.reports.export', [
            'type' => 'monthly',
            'month' => 12,
            'year' => 2026,
            'campaign_id' => $campaign->id,
        ]));

        $response->assertOk();
        $this->assertStringStartsWith(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('Content-Type'),
        );
        $this->assertStringContainsString(
            "laporan-donasi-niskala-bulanan-2026-12-campaign-{$campaign->id}.xlsx",
            (string) $response->headers->get('Content-Disposition'),
        );

        $binary = (string) $response->getContent();
        $this->assertStringStartsWith("PK\x03\x04", $binary);

        $entries = $this->extractStoredZipEntries($binary);
        $this->assertArrayHasKey('xl/styles.xml', $entries);
        $this->assertArrayHasKey('xl/worksheets/sheet1.xml', $entries);

        $stylesXml = $entries['xl/styles.xml'];
        $sheetXml = $entries['xl/worksheets/sheet1.xml'];

        // Formal corporate styles: light gray #F3F4F6 header, bold black font, thin borders, zero website colors
        $this->assertStringContainsString('rgb="FFF3F4F6"', $stylesXml);
        $this->assertStringContainsString('<font><b/><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/></font>', $stylesXml);
        $this->assertStringContainsString('<left style="thin">', $stylesXml);
        $this->assertStringContainsString('fontId="0" fillId="0" borderId="1"', $stylesXml);
        $this->assertStringContainsString('fontId="1" fillId="0" borderId="1"', $stylesXml);
        $this->assertStringNotContainsString('CCF348', $stylesXml);
        $this->assertStringNotContainsString('14453D', $stylesXml);
        $this->assertStringNotContainsString('0A1A60', $stylesXml);
        $this->assertStringNotContainsString('D95D24', $stylesXml);

        // Worksheet content: auto-sized columns, headers, sanitized filtered data, bold uppercase total
        $this->assertStringContainsString('bestFit="1" customWidth="1"', $sheetXml);
        $this->assertStringContainsString('Tanggal (WIB)', $sheetXml);
        $this->assertStringContainsString('ID Transaksi', $sheetXml);
        $this->assertStringContainsString('Nama Campaign', $sheetXml);
        $this->assertStringContainsString('Email Donatur', $sheetXml);
        $this->assertStringContainsString('Nominal (Rp)', $sheetXml);
        $this->assertStringContainsString((string) $matchingPaid->receipt_token, $sheetXml);
        $this->assertStringContainsString('&apos;=SUM(1+1) Campaign Uji Formula', $sheetXml);
        $this->assertStringContainsString('donatur.excel@example.com', $sheetXml);
        $this->assertStringContainsString('<c r="D3" s="5" t="inlineStr"><is><t xml:space="preserve">TOTAL DANA MASUK</t></is></c>', $sheetXml);
        $this->assertStringContainsString('<c r="E3" s="6"><v>175000.00</v></c>', $sheetXml);
        $this->assertStringNotContainsString('pending.excel@example.com', $sheetXml);
        $this->assertStringNotContainsString('other.excel@example.com', $sheetXml);

        // Yearly Excel export filename check
        $yearlyResponse = $this->actingAs($admin)->get(route('admin.reports.export', [
            'type' => 'yearly',
            'year' => 2026,
        ]));

        $yearlyResponse->assertOk();
        $this->assertStringContainsString(
            'laporan-donasi-niskala-tahunan-2026.xlsx',
            (string) $yearlyResponse->headers->get('Content-Disposition'),
        );
    }

    /**
     * Extract uncompressed (method 0) ZIP archive entries for deterministic XLSX inspection.
     *
     * @return array<string, string>
     */
    private function extractStoredZipEntries(string $binary): array
    {
        $entries = [];
        $offset = 0;
        $length = strlen($binary);

        while ($offset + 30 <= $length && substr($binary, $offset, 4) === "PK\x03\x04") {
            /** @var array{size: int, name_len: int, extra_len: int} $header */
            $header = unpack('Vsize/vname_len/vextra_len', substr($binary, $offset + 22, 8));
            $nameStart = $offset + 30;
            $name = substr($binary, $nameStart, $header['name_len']);
            $dataStart = $nameStart + $header['name_len'] + $header['extra_len'];
            $entries[$name] = substr($binary, $dataStart, $header['size']);
            $offset = $dataStart + $header['size'];
        }

        return $entries;
    }

    public function test_guests_and_non_admin_users_cannot_access_reports_or_export(): void
    {
        $regularUser = User::factory()->create(['is_admin' => false]);

        $this->get(route('admin.reports.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.reports.export'))->assertRedirect(route('admin.login'));

        $this->actingAs($regularUser)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($regularUser)->get(route('admin.reports.export'))->assertForbidden();
    }
}
