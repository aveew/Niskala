<?php

namespace Tests\Feature\Http\Controllers;

use App\Mail\DonationApprovedMail;
use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class MidtransWebhookControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string TEST_SERVER_KEY = 'SB-Mid-server-webhook-test';

    public function test_settlement_webhook_updates_donation_to_paid_increments_campaign_and_sends_receipt_email(): void
    {
        Mail::fake();
        config()->set('services.midtrans.server_key', self::TEST_SERVER_KEY);
        [$campaign, $donation] = $this->createPendingDonation(50000, 'donatur.settlement@gmail.com');
        $payload = $this->signedWebhookPayload($donation, '200', '50000.00', 'settlement', 'accept');

        $response = $this->postJson(route('midtrans.webhook'), $payload);

        $response->assertOk()
            ->assertExactJson([
                'status' => 'ok',
                'data' => [
                    'id' => $donation->id,
                    'status_pembayaran' => Donation::STATUS_PAID,
                ],
            ]);

        $freshDonation = $donation->fresh();
        $this->assertSame(Donation::STATUS_PAID, $freshDonation->status_pembayaran);
        $this->assertMatchesRegularExpression('/^\d{6}-[0-9A-Z]{4}$/', (string) $freshDonation->receipt_token);
        $this->assertSame('50000.00', $campaign->fresh()->current_amount);

        Mail::assertSentCount(1);
        Mail::assertSent(
            DonationApprovedMail::class,
            fn (DonationApprovedMail $mail): bool => $mail->hasTo('donatur.settlement@gmail.com')
                && $mail->donation->is($donation),
        );
    }

    public function test_capture_accept_webhook_updates_donation_to_paid_and_sends_receipt_email(): void
    {
        Mail::fake();
        config()->set('services.midtrans.server_key', self::TEST_SERVER_KEY);
        [$campaign, $donation] = $this->createPendingDonation(75000, 'donatur.capture@gmail.com');
        $payload = $this->signedWebhookPayload($donation, '200', '75000.00', 'capture', 'accept');

        $this->postJson(route('midtrans.webhook'), $payload)->assertOk();

        $this->assertSame(Donation::STATUS_PAID, $donation->fresh()->status_pembayaran);
        $this->assertSame('75000.00', $campaign->fresh()->current_amount);

        Mail::assertSentCount(1);
        Mail::assertSent(
            DonationApprovedMail::class,
            fn (DonationApprovedMail $mail): bool => $mail->hasTo('donatur.capture@gmail.com')
                && $mail->donation->is($donation),
        );
    }

    public function test_duplicate_settlement_webhook_is_idempotent_and_sends_receipt_email_only_once(): void
    {
        Mail::fake();
        config()->set('services.midtrans.server_key', self::TEST_SERVER_KEY);
        [$campaign, $donation] = $this->createPendingDonation(100000, 'idempotent@gmail.com');
        $payload = $this->signedWebhookPayload($donation, '200', '100000.00', 'settlement', 'accept');

        $this->postJson(route('midtrans.webhook'), $payload)->assertOk();
        $this->postJson(route('midtrans.webhook'), $payload)->assertOk();

        $this->assertSame(Donation::STATUS_PAID, $donation->fresh()->status_pembayaran);
        $this->assertSame('100000.00', $campaign->fresh()->current_amount);
        Mail::assertSentCount(1);
    }

    public function test_webhook_returns_ok_and_preserves_paid_status_even_if_smtp_throws(): void
    {
        config()->set('services.midtrans.server_key', self::TEST_SERVER_KEY);
        [$campaign, $donation] = $this->createPendingDonation(60000, 'smtp.fail@gmail.com');
        $payload = $this->signedWebhookPayload($donation, '200', '60000.00', 'settlement', 'accept');

        Mail::shouldReceive('to')
            ->once()
            ->with('smtp.fail@gmail.com')
            ->andThrow(new RuntimeException('SMTP connection refused'));

        $this->postJson(route('midtrans.webhook'), $payload)->assertOk();

        $this->assertSame(Donation::STATUS_PAID, $donation->fresh()->status_pembayaran);
        $this->assertSame('60000.00', $campaign->fresh()->current_amount);
    }

    public function test_capture_with_challenge_fraud_status_keeps_donation_pending_without_sending_email(): void
    {
        Mail::fake();
        config()->set('services.midtrans.server_key', self::TEST_SERVER_KEY);
        [$campaign, $donation] = $this->createPendingDonation(50000);
        $payload = $this->signedWebhookPayload($donation, '200', '50000.00', 'capture', 'challenge');

        $response = $this->postJson(route('midtrans.webhook'), $payload);

        $response->assertOk()
            ->assertJsonPath('data.status_pembayaran', Donation::STATUS_PENDING);

        $this->assertSame(Donation::STATUS_PENDING, $donation->fresh()->status_pembayaran);
        $this->assertSame('0.00', $campaign->fresh()->current_amount);
        Mail::assertNothingSent();
    }

    public function test_expire_webhook_updates_donation_status_to_expired_without_incrementing_campaign_or_sending_email(): void
    {
        Mail::fake();
        config()->set('services.midtrans.server_key', self::TEST_SERVER_KEY);
        [$campaign, $donation] = $this->createPendingDonation(50000);
        $payload = $this->signedWebhookPayload($donation, '202', '50000.00', 'expire');

        $response = $this->postJson(route('midtrans.webhook'), $payload);

        $response->assertOk()
            ->assertJsonPath('data.status_pembayaran', Donation::STATUS_EXPIRED);

        $this->assertSame(Donation::STATUS_EXPIRED, $donation->fresh()->status_pembayaran);
        $this->assertSame('0.00', $campaign->fresh()->current_amount);
        Mail::assertNothingSent();
    }

    public function test_invalid_signature_returns_403_and_does_not_modify_donation(): void
    {
        Mail::fake();
        config()->set('services.midtrans.server_key', self::TEST_SERVER_KEY);
        [$campaign, $donation] = $this->createPendingDonation(50000);

        $response = $this->postJson(route('midtrans.webhook'), [
            'order_id' => 'DONATION-'.$donation->id,
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'transaction_status' => 'settlement',
            'signature_key' => 'forged-invalid-signature',
        ]);

        $response->assertForbidden()
            ->assertJsonPath('status', 'error');

        $this->assertSame(Donation::STATUS_PENDING, $donation->fresh()->status_pembayaran);
        $this->assertSame('0.00', $campaign->fresh()->current_amount);
        Mail::assertNothingSent();
    }

    public function test_unknown_order_id_returns_404(): void
    {
        Mail::fake();
        config()->set('services.midtrans.server_key', self::TEST_SERVER_KEY);
        $signature = hash('sha512', 'DONATION-9999920050000.00'.self::TEST_SERVER_KEY);

        $response = $this->postJson(route('midtrans.webhook'), [
            'order_id' => 'DONATION-99999',
            'status_code' => '200',
            'gross_amount' => '50000.00',
            'transaction_status' => 'settlement',
            'signature_key' => $signature,
        ]);

        $response->assertNotFound()
            ->assertJsonPath('status', 'error');
        Mail::assertNothingSent();
    }

    /**
     * @return array{0: Campaign, 1: Donation}
     */
    private function createPendingDonation(int $amount, string $email = 'donatur@example.com'): array
    {
        $campaign = Campaign::query()->create([
            'title' => 'Bantuan Banjir Bandang',
            'slug' => 'bantuan-banjir-bandang',
            'description' => 'Penggalangan dana darurat.',
            'target_amount' => 100000000,
            'current_amount' => 0,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $donation = $campaign->donations()->create([
            'donor_email' => $email,
            'amount' => $amount,
            'status_pembayaran' => Donation::STATUS_PENDING,
            'snap_token' => 'snap-token-initial',
        ]);

        return [$campaign, $donation];
    }

    /**
     * @return array<string, string>
     */
    private function signedWebhookPayload(
        Donation $donation,
        string $statusCode,
        string $grossAmount,
        string $transactionStatus,
        ?string $fraudStatus = null,
    ): array {
        $orderId = 'DONATION-'.$donation->id;
        $signatureKey = hash('sha512', $orderId.$statusCode.$grossAmount.self::TEST_SERVER_KEY);

        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => $transactionStatus,
            'signature_key' => $signatureKey,
        ];

        if ($fraudStatus !== null) {
            $payload['fraud_status'] = $fraudStatus;
        }

        return $payload;
    }
}
