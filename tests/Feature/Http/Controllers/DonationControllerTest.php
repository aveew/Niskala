<?php

namespace Tests\Feature\Http\Controllers;

use App\Mail\DonationCreatedMail;
use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DonationControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_valid_donation_creates_pending_record_generates_snap_token_queues_mail_and_returns_201(): void
    {
        $this->travelTo('2026-12-05 10:00:00');
        config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');
        config()->set('services.midtrans.is_production', false);

        Mail::fake();
        Http::preventStrayRequests();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-abc123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-abc123',
            ]),
        ]);

        $campaign = $this->createCampaign();

        $response = $this->postJson(route('donations.store'), [
            'campaign_id' => $campaign->id,
            'donor_email' => 'donatur@example.com',
            'amount' => 50000,
        ]);

        $donation = Donation::query()->firstOrFail();

        $response->assertCreated()
            ->assertExactJson([
                'status' => 'success',
                'message' => 'Donasi berhasil dibuat dan menunggu pembayaran.',
                'snap_token' => 'snap-token-abc123',
                'data' => [
                    'id' => $donation->id,
                    'receipt_token' => $donation->receipt_token,
                    'campaign_id' => $campaign->id,
                    'donor_email' => 'donatur@example.com',
                    'amount' => '50000.00',
                    'status_pembayaran' => Donation::STATUS_PENDING,
                    'snap_token' => 'snap-token-abc123',
                ],
            ]);

        $this->assertDatabaseCount('donations', 1);
        $this->assertDatabaseHas('donations', [
            'id' => $donation->id,
            'campaign_id' => $campaign->id,
            'donor_email' => 'donatur@example.com',
            'status_pembayaran' => Donation::STATUS_PENDING,
            'snap_token' => 'snap-token-abc123',
        ]);
        $this->assertMatchesRegularExpression('/^051226-[0-9A-Z]{4}$/', (string) $donation->receipt_token);

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            && $request['transaction_details']['order_id'] === 'DONATION-'.$donation->id
            && $request['transaction_details']['gross_amount'] === 50000
            && $request['customer_details']['email'] === 'donatur@example.com');

        Mail::assertQueuedCount(1);
        Mail::assertQueued(
            DonationCreatedMail::class,
            fn (DonationCreatedMail $mail): bool => $mail->hasTo('donatur@example.com')
                && $mail->donation->is($donation),
        );
    }

    public function test_amount_exactly_10000_is_accepted_and_ignores_spoofed_payment_status(): void
    {
        config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');
        config()->set('services.midtrans.is_production', false);

        Mail::fake();
        Http::preventStrayRequests();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-min-amount',
            ]),
        ]);

        $campaign = $this->createCampaign();

        $response = $this->postJson(route('donations.store'), [
            'campaign_id' => $campaign->id,
            'donor_email' => 'guest@example.com',
            'amount' => 10000,
            'status_pembayaran' => 'paid',
        ]);

        $response->assertCreated()
            ->assertJsonPath('snap_token', 'snap-token-min-amount')
            ->assertJsonPath('data.amount', '10000.00')
            ->assertJsonPath('data.status_pembayaran', Donation::STATUS_PENDING);

        $this->assertDatabaseHas('donations', [
            'donor_email' => 'guest@example.com',
            'status_pembayaran' => Donation::STATUS_PENDING,
            'snap_token' => 'snap-token-min-amount',
        ]);

        Mail::assertQueued(DonationCreatedMail::class);
    }

    public function test_returns_502_and_rolls_back_donation_when_midtrans_returns_500(): void
    {
        config()->set('services.midtrans.server_key', 'SB-Mid-server-test-key');
        config()->set('services.midtrans.is_production', false);

        Mail::fake();
        Http::preventStrayRequests();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(
                ['error_messages' => ['Internal Midtrans error']],
                500,
            ),
        ]);

        $campaign = $this->createCampaign();

        $response = $this->postJson(route('donations.store'), [
            'campaign_id' => $campaign->id,
            'donor_email' => 'donatur@example.com',
            'amount' => 50000,
        ]);

        $response->assertStatus(502)
            ->assertJsonPath('status', 'error');

        $this->assertDatabaseCount('donations', 0);
        Mail::assertNothingQueued();
    }

    public function test_empty_payload_returns_422_for_all_required_fields(): void
    {
        Mail::fake();
        Http::preventStrayRequests();

        $response = $this->postJson(route('donations.store'), []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'campaign_id' => 'The campaign id field is required.',
                'donor_email' => 'The donor email field is required.',
                'amount' => 'The amount field is required.',
            ]);

        $this->assertDatabaseCount('donations', 0);
        Mail::assertNothingQueued();
        Http::assertNothingSent();
    }

    public function test_invalid_donor_email_returns_422_and_does_not_create_donation(): void
    {
        Mail::fake();
        Http::preventStrayRequests();
        $campaign = $this->createCampaign();

        $response = $this->postJson(route('donations.store'), [
            'campaign_id' => $campaign->id,
            'donor_email' => 'bukan-email',
            'amount' => 25000,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'donor_email' => 'The donor email field must be a valid email address.',
            ]);

        $this->assertDatabaseCount('donations', 0);
        Mail::assertNothingQueued();
        Http::assertNothingSent();
    }

    public function test_amount_below_10000_returns_422_and_does_not_create_donation(): void
    {
        Mail::fake();
        Http::preventStrayRequests();
        $campaign = $this->createCampaign();

        $response = $this->postJson(route('donations.store'), [
            'campaign_id' => $campaign->id,
            'donor_email' => 'donatur@example.com',
            'amount' => 9999,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'amount' => 'The amount field must be at least 10000.',
            ]);

        $this->assertDatabaseCount('donations', 0);
        Mail::assertNothingQueued();
        Http::assertNothingSent();
    }

    public function test_nonexistent_campaign_id_returns_422_and_does_not_create_donation(): void
    {
        Mail::fake();
        Http::preventStrayRequests();

        $response = $this->postJson(route('donations.store'), [
            'campaign_id' => 999999,
            'donor_email' => 'donatur@example.com',
            'amount' => 25000,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'campaign_id' => 'The selected campaign id is invalid.',
            ]);

        $this->assertDatabaseCount('donations', 0);
        Mail::assertNothingQueued();
        Http::assertNothingSent();
    }

    public function test_non_active_campaign_returns_422_and_does_not_create_donation(): void
    {
        Mail::fake();
        Http::preventStrayRequests();

        $completedCampaign = Campaign::query()->create([
            'title' => 'Campaign Selesai',
            'slug' => 'campaign-selesai',
            'description' => 'Sudah ditutup.',
            'target_amount' => 50000000,
            'current_amount' => 50000000,
            'status' => Campaign::STATUS_COMPLETED,
        ]);

        $response = $this->postJson(route('donations.store'), [
            'campaign_id' => $completedCampaign->id,
            'donor_email' => 'donatur@example.com',
            'amount' => 25000,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors([
                'campaign_id' => 'The selected campaign id is invalid.',
            ]);

        $this->assertDatabaseCount('donations', 0);
        Mail::assertNothingQueued();
        Http::assertNothingSent();
    }

    public function test_public_receipt_page_displays_official_receipt_by_token_and_returns_404_for_unknown_token(): void
    {
        $this->travelTo('2026-12-05 09:00:00');
        $campaign = $this->createCampaign();
        $receiptNumber = '051226-7K5X';

        $donation = $campaign->donations()->create([
            'donor_email' => 'pembayar.sah@gmail.com',
            'amount' => 150000,
            'status_pembayaran' => Donation::STATUS_PAID,
            'receipt_token' => $receiptNumber,
        ]);

        $this->get(route('donation.receipt', $receiptNumber))
            ->assertOk()
            ->assertViewIs('donations.receipt')
            ->assertSee('Kuitansi Digital Donasi')
            ->assertSee('Nomor Bukti Donasi')
            ->assertSee($receiptNumber)
            ->assertDontSee('DONATION-'.$donation->id)
            ->assertDontSee('(#'.$donation->id.')')
            ->assertSee('Bantuan Darurat Gempa Cianjur')
            ->assertSee('pembayar.sah@gmail.com')
            ->assertSee('Rp 150.000')
            ->assertSee('PAID')
            ->assertSee('05 Dec 2026, 16:00 WIB')
            ->assertSee('@media print', false)
            ->assertSee('[data-admin-topbar]', false)
            ->assertSee('box-shadow: none !important;', false);

        $this->get(route('campaigns.show', $campaign))
            ->assertOk()
            ->assertSee('payload?.data?.receipt_token', false)
            ->assertSee('Nomor Bukti Donasi:', false)
            ->assertDontSee('(#${payload.data.id})', false);

        $this->get(route('donation.receipt', 'token-tidak-ditemukan'))->assertNotFound();
    }

    private function createCampaign(): Campaign
    {
        return Campaign::query()->create([
            'title' => 'Bantuan Darurat Gempa Cianjur',
            'slug' => 'bantuan-darurat-gempa-cianjur',
            'description' => 'Penggalangan dana tanggap darurat.',
            'target_amount' => 100000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);
    }
}
