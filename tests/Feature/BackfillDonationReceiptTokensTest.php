<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BackfillDonationReceiptTokensTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_backfill_command_generates_nanoid_tokens_for_missing_and_legacy_uuid_rows_while_preserving_valid_tokens(): void
    {
        $campaign = Campaign::query()->create([
            'title' => 'Bantuan Banjir Backfill',
            'slug' => 'bantuan-banjir-backfill',
            'description' => 'Pengujian backfill receipt token.',
            'target_amount' => 50000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        // Insert raw rows bypassing Eloquent creating hook to simulate legacy DB records
        $nullTokenId = DB::table('donations')->insertGetId([
            'campaign_id' => $campaign->id,
            'donor_email' => 'null.token@example.com',
            'amount' => 50000,
            'status_pembayaran' => Donation::STATUS_PAID,
            'receipt_token' => null,
            'created_at' => '2026-11-15 10:00:00',
            'updated_at' => '2026-11-15 10:00:00',
        ]);

        $uuidTokenId = DB::table('donations')->insertGetId([
            'campaign_id' => $campaign->id,
            'donor_email' => 'legacy.uuid@example.com',
            'amount' => 75000,
            'status_pembayaran' => Donation::STATUS_PAID,
            'receipt_token' => '550e8400-e29b-41d4-a716-446655440000',
            'created_at' => '2026-12-01 08:30:00',
            'updated_at' => '2026-12-01 08:30:00',
        ]);

        $validToken = '051226-7K5X';
        $validTokenId = DB::table('donations')->insertGetId([
            'campaign_id' => $campaign->id,
            'donor_email' => 'already.valid@example.com',
            'amount' => 100000,
            'status_pembayaran' => Donation::STATUS_PAID,
            'receipt_token' => $validToken,
            'created_at' => '2026-12-05 09:00:00',
            'updated_at' => '2026-12-05 09:00:00',
        ]);

        $this->artisan('donations:backfill-receipt-tokens')
            ->expectsOutputToContain('2 data donasi')
            ->assertSuccessful();

        $nullTokenDonation = Donation::query()->findOrFail($nullTokenId);
        $uuidTokenDonation = Donation::query()->findOrFail($uuidTokenId);
        $validTokenDonation = Donation::query()->findOrFail($validTokenId);

        $this->assertMatchesRegularExpression('/^151126-[0-9A-Z]{4}$/', (string) $nullTokenDonation->receipt_token);
        $this->assertMatchesRegularExpression('/^011226-[0-9A-Z]{4}$/', (string) $uuidTokenDonation->receipt_token);
        $this->assertSame($validToken, $validTokenDonation->receipt_token);

        // Running a second time is idempotent and reports zero updates
        $this->artisan('donations:backfill-receipt-tokens')
            ->expectsOutputToContain('sudah memiliki Nomor Bukti Donasi')
            ->assertSuccessful();
    }
}
