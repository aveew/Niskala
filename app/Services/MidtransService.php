<?php

namespace App\Services;

use App\Models\Donation;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class MidtransService
{
    private const string SANDBOX_SNAP_URL = 'https://app.sandbox.midtrans.com/snap/v1/transactions';

    private const string PRODUCTION_SNAP_URL = 'https://app.midtrans.com/snap/v1/transactions';

    /**
     * Create a Midtrans Snap transaction token for the given donation.
     *
     * @throws ConnectionException
     * @throws RequestException
     * @throws RuntimeException
     */
    public function createSnapToken(Donation $donation): string
    {
        $serverKey = (string) config('services.midtrans.server_key', '');

        if ($serverKey === '') {
            throw new RuntimeException('Midtrans server key is not configured.');
        }

        $donation->loadMissing('campaign');

        $grossAmount = (int) round((float) $donation->amount);
        $itemName = Str::limit($donation->campaign?->title ?? 'Donasi Niskala', 50, '');

        $payload = [
            'transaction_details' => [
                'order_id' => $this->orderIdFor($donation),
                'gross_amount' => $grossAmount,
            ],
            'customer_details' => [
                'email' => $donation->donor_email,
            ],
            'item_details' => [
                [
                    'id' => 'CAMPAIGN-'.$donation->campaign_id,
                    'price' => $grossAmount,
                    'quantity' => 1,
                    'name' => $itemName,
                ],
            ],
        ];

        $response = Http::acceptJson()
            ->asJson()
            ->withBasicAuth($serverKey, '')
            ->connectTimeout(5)
            ->timeout((int) config('services.midtrans.timeout', 15))
            ->post($this->snapTransactionUrl(), $payload)
            ->throw();

        $token = $response->json('token');

        if (! is_string($token) || trim($token) === '') {
            throw new RuntimeException('Midtrans response did not include a snap token.');
        }

        return $token;
    }

    /**
     * Verify a Midtrans webhook notification signature using SHA-512.
     */
    public function isValidSignature(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $signatureKey,
    ): bool {
        $serverKey = (string) config('services.midtrans.server_key', '');

        if ($serverKey === '' || $signatureKey === '') {
            return false;
        }

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expectedSignature, $signatureKey);
    }

    /**
     * Map Midtrans transaction and fraud statuses to an internal donation status.
     */
    public function resolvePaymentStatus(string $transactionStatus, ?string $fraudStatus = null): string
    {
        return match ($transactionStatus) {
            'settlement' => Donation::STATUS_PAID,
            'capture' => match ($fraudStatus) {
                'challenge' => Donation::STATUS_PENDING,
                null, '', 'accept' => Donation::STATUS_PAID,
                default => Donation::STATUS_FAILED,
            },
            'expire' => Donation::STATUS_EXPIRED,
            'deny', 'cancel', 'failure' => Donation::STATUS_FAILED,
            default => Donation::STATUS_PENDING,
        };
    }

    /**
     * Build the unique Midtrans order identifier for a donation.
     */
    public function orderIdFor(Donation $donation): string
    {
        return 'DONATION-'.$donation->id;
    }

    /**
     * Extract the local donation ID from a Midtrans order identifier.
     */
    public function extractDonationId(string $orderId): ?int
    {
        if (preg_match('/^DONATION-(\d+)$/', $orderId, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * Resolve the configured Midtrans Snap transaction endpoint URL.
     */
    public function snapTransactionUrl(): string
    {
        $configuredUrl = config('services.midtrans.snap_url');

        if (is_string($configuredUrl) && trim($configuredUrl) !== '') {
            return $configuredUrl;
        }

        return (bool) config('services.midtrans.is_production', false)
            ? self::PRODUCTION_SNAP_URL
            : self::SANDBOX_SNAP_URL;
    }
}
