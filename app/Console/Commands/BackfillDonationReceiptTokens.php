<?php

namespace App\Console\Commands;

use App\Models\Donation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('donations:backfill-receipt-tokens')]
#[Description('Generate DDMMYY-NanoID receipt tokens for existing donations that are missing one or still use a legacy format.')]
class BackfillDonationReceiptTokens extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $updatedCount = 0;

        Donation::query()
            ->orderBy('id')
            ->chunkById(100, function ($donations) use (&$updatedCount): void {
                foreach ($donations as $donation) {
                    if (Donation::hasValidReceiptTokenFormat($donation->receipt_token)) {
                        continue;
                    }

                    $donation->forceFill([
                        'receipt_token' => Donation::generateReceiptToken($donation->created_at ?? now()),
                    ])->saveQuietly();

                    $updatedCount++;
                }
            });

        if ($updatedCount === 0) {
            $this->info('Seluruh data donasi sudah memiliki Nomor Bukti Donasi berformat DDMMYY-NanoID.');

            return self::SUCCESS;
        }

        $this->info("Berhasil memperbarui {$updatedCount} data donasi ke format Nomor Bukti Donasi DDMMYY-NanoID.");

        return self::SUCCESS;
    }
}
