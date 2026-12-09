<?php

namespace Tests\Feature\Services;

use App\Models\Campaign;
use App\Models\Donation;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class MidtransServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_creates_snap_token_using_basic_auth_and_truncates_long_item_name(): void
    {
        config()->set('services.midtrans.server_key', 'SB-Mid-server-secret-123');
        config()->set('services.midtrans.is_production', false);

        Http::preventStrayRequests();
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-xyz-789',
            ]),
        ]);

        $campaign = Campaign::query()->create([
            'title' => str_repeat('Bantuan Darurat Kemanusiaan ', 4),
            'slug' => 'bantuan-darurat-panjang',
            'description' => 'Deskripsi campaign.',
            'target_amount' => 100000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $donation = $campaign->donations()->create([
            'donor_email' => 'donatur@example.com',
            'amount' => 75000,
            'status_pembayaran' => Donation::STATUS_PENDING,
        ]);

        $token = app(MidtransService::class)->createSnapToken($donation);

        $this->assertSame('snap-xyz-789', $token);
        Http::assertSent(function (Request $request) use ($donation): bool {
            $expectedAuth = 'Basic '.base64_encode('SB-Mid-server-secret-123:');

            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->hasHeader('Authorization', $expectedAuth)
                && $request['transaction_details']['order_id'] === 'DONATION-'.$donation->id
                && $request['transaction_details']['gross_amount'] === 75000
                && mb_strlen($request['item_details'][0]['name']) <= 50;
        });
    }

    public function test_throws_runtime_exception_when_server_key_is_missing(): void
    {
        config()->set('services.midtrans.server_key', '');
        Http::preventStrayRequests();

        $campaign = Campaign::query()->create([
            'title' => 'Bantuan Gempa',
            'slug' => 'bantuan-gempa',
            'description' => 'Deskripsi.',
            'target_amount' => 50000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $donation = $campaign->donations()->create([
            'donor_email' => 'donatur@example.com',
            'amount' => 25000,
            'status_pembayaran' => Donation::STATUS_PENDING,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Midtrans server key is not configured.');

        app(MidtransService::class)->createSnapToken($donation);
    }

    public function test_validates_sha512_webhook_signature(): void
    {
        config()->set('services.midtrans.server_key', 'SB-Mid-server-secret-123');
        $service = app(MidtransService::class);
        $validSignature = hash('sha512', 'DONATION-1520050000.00SB-Mid-server-secret-123');

        $this->assertTrue($service->isValidSignature('DONATION-15', '200', '50000.00', $validSignature));
        $this->assertFalse($service->isValidSignature('DONATION-15', '200', '50000.00', 'tampered-signature'));
    }

    public function test_uses_production_snap_endpoint_when_is_production_is_true(): void
    {
        config()->set('services.midtrans.server_key', 'Mid-server-prod-key');
        config()->set('services.midtrans.is_production', true);
        config()->set('services.midtrans.snap_url', null);

        Http::preventStrayRequests();
        Http::fake([
            'https://app.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-prod-token',
            ]),
        ]);

        $campaign = Campaign::query()->create([
            'title' => 'Bantuan Gempa',
            'slug' => 'bantuan-gempa-prod',
            'description' => 'Deskripsi.',
            'target_amount' => 50000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $donation = $campaign->donations()->create([
            'donor_email' => 'donatur@example.com',
            'amount' => 50000,
            'status_pembayaran' => Donation::STATUS_PENDING,
        ]);

        $token = app(MidtransService::class)->createSnapToken($donation);

        $this->assertSame('snap-prod-token', $token);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://app.midtrans.com/snap/v1/transactions');
    }
}
