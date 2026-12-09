<?php

namespace Tests\Unit;

use App\Models\Donation;
use Hidehalo\Nanoid\Client;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class DonationLogicTest extends TestCase
{
    public function test_nanoid_receipt_token_generation_always_matches_ddmmyy_format(): void
    {
        $client = new Client;
        $datePrefix = '091226';

        for ($attempt = 0; $attempt < 50; $attempt++) {
            $token = $datePrefix.'-'.$client->formattedId(
                Donation::RECEIPT_NANOID_ALPHABET,
                Donation::RECEIPT_NANOID_LENGTH,
            );

            $this->assertSame(11, strlen($token));
            $this->assertStringStartsWith($datePrefix.'-', $token);
            $this->assertMatchesRegularExpression(Donation::RECEIPT_TOKEN_PATTERN, $token);
            $this->assertTrue(Donation::hasValidReceiptTokenFormat($token));
        }
    }

    #[TestWith(['091226-7K5X', true])]
    #[TestWith(['010126-0000', true])]
    #[TestWith(['091226-7k5x', false])]
    #[TestWith(['091226-7K5', false])]
    #[TestWith(['091226-7K5XY', false])]
    #[TestWith(['91226-7K5X', false])]
    #[TestWith(['', false])]
    #[TestWith([null, false])]
    public function test_receipt_token_format_validator_accepts_only_valid_ddmmyy_nanoid(?string $token, bool $expected): void
    {
        $this->assertSame($expected, Donation::hasValidReceiptTokenFormat($token));
    }

    #[TestWith([0.0, 1000000.0, 0])]
    #[TestWith([250000.0, 1000000.0, 25])]
    #[TestWith([333333.0, 1000000.0, 33])]
    #[TestWith([666667.0, 1000000.0, 67])]
    #[TestWith([1000000.0, 1000000.0, 100])]
    #[TestWith([1500000.0, 1000000.0, 100])]
    #[TestWith([500000.0, 0.0, 0])]
    #[TestWith([0.0, 0.0, 0])]
    #[TestWith([500000.0, -1000.0, 0])]
    public function test_progress_bar_percentage_calculation_handles_normal_overfunded_and_zero_target(
        float $currentAmount,
        float $targetAmount,
        int $expectedPercent,
    ): void {
        $progressPercent = $this->calculateProgressPercent($currentAmount, $targetAmount);

        $this->assertSame($expectedPercent, $progressPercent);
    }

    private function calculateProgressPercent(float $currentAmount, float $targetAmount): int
    {
        if ($targetAmount <= 0) {
            return 0;
        }

        return min(100, (int) round(($currentAmount / $targetAmount) * 100));
    }
}
