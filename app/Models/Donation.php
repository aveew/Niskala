<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Hidehalo\Nanoid\Client;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'campaign_id',
    'donor_email',
    'amount',
    'status_pembayaran',
    'snap_token',
    'receipt_token',
])]
class Donation extends Model
{
    public const string STATUS_PENDING = 'pending';

    public const string STATUS_PAID = 'paid';

    public const string STATUS_FAILED = 'failed';

    public const string STATUS_EXPIRED = 'expired';

    public const string RECEIPT_NANOID_ALPHABET = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public const int RECEIPT_NANOID_LENGTH = 4;

    public const string RECEIPT_TOKEN_PATTERN = '/^\d{6}-[0-9A-Z]{4}$/';

    /**
     * Bootstrap the model and ensure every newly created donation receives a DDMMYY-NanoID receipt token.
     */
    protected static function booted(): void
    {
        static::creating(function (Donation $donation): void {
            if (! self::hasValidReceiptTokenFormat($donation->receipt_token)) {
                $donation->receipt_token = self::generateReceiptToken($donation->created_at ?? now());
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    /**
     * Get the campaign that owns the donation.
     *
     * @return BelongsTo<Campaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * Determine whether the given token matches the official DDMMYY-XXXX NanoID receipt format.
     */
    public static function hasValidReceiptTokenFormat(?string $token): bool
    {
        return is_string($token) && preg_match(self::RECEIPT_TOKEN_PATTERN, $token) === 1;
    }

    /**
     * Generate a unique public receipt reference in DDMMYY-XXXX NanoID format (e.g. 051226-7K5X).
     */
    public static function generateReceiptToken(?CarbonInterface $date = null): string
    {
        $nanoid = new Client;
        $datePrefix = ($date ?? now())->format('dmy');

        do {
            $token = $datePrefix.'-'.$nanoid->formattedId(
                self::RECEIPT_NANOID_ALPHABET,
                self::RECEIPT_NANOID_LENGTH,
            );
        } while (self::query()->where('receipt_token', $token)->exists());

        return $token;
    }

    /**
     * Ensure the donation has a unique DDMMYY-NanoID receipt token, persisting one if missing or legacy.
     */
    public function ensureReceiptToken(): string
    {
        if (self::hasValidReceiptTokenFormat($this->receipt_token)) {
            return (string) $this->receipt_token;
        }

        $token = self::generateReceiptToken($this->created_at ?? now());
        $this->forceFill(['receipt_token' => $token])->saveQuietly();

        return $token;
    }

    /**
     * Return a privacy-masked representation of the donor email (e.g. raf***@gmail.com).
     */
    public function maskedDonorEmail(): string
    {
        $email = trim((string) $this->donor_email);

        if (! str_contains($email, '@')) {
            return '***';
        }

        [$localPart, $domainPart] = explode('@', $email, 2);
        $localLength = mb_strlen($localPart);

        $visiblePrefix = match (true) {
            $localLength >= 3 => mb_substr($localPart, 0, 3),
            $localLength === 2 => mb_substr($localPart, 0, 1),
            default => '',
        };

        return "{$visiblePrefix}***@{$domainPart}";
    }
}
