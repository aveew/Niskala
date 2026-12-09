<?php

namespace Tests\Feature\Mail;

use App\Mail\DonationCreatedMail;
use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DonationCreatedMailTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_mailable_implements_should_queue_and_renders_donation_details(): void
    {
        $campaign = Campaign::query()->create([
            'title' => 'Bantuan Banjir Demak',
            'slug' => 'bantuan-banjir-demak',
            'description' => 'Bantuan logistik warga terdampak banjir.',
            'target_amount' => 75000000,
            'status' => 'active',
        ]);

        $donation = $campaign->donations()->create([
            'donor_email' => 'donatur@example.com',
            'amount' => 50000,
            'status_pembayaran' => Donation::STATUS_PENDING,
        ]);

        $mailable = new DonationCreatedMail($donation);

        $this->assertInstanceOf(ShouldQueue::class, $mailable);
        $this->assertTrue($mailable->afterCommit);
        $this->assertMatchesRegularExpression('/^\d{6}-[0-9A-Z]{4}$/', (string) $donation->receipt_token);
        $mailable->assertHasSubject('Konfirmasi Donasi Niskala - '.$donation->receipt_token);
        $mailable->assertSeeInHtml('donatur@example.com');
        $mailable->assertSeeInHtml('Bantuan Banjir Demak');
        $mailable->assertSeeInHtml('Nomor Bukti Donasi');
        $mailable->assertSeeInHtml((string) $donation->receipt_token);
        $mailable->assertDontSeeInHtml('ID Donasi');
        $mailable->assertDontSeeInHtml('>#'.$donation->id.'<', false);
        $mailable->assertSeeInHtml('Rp 50.000');
        $mailable->assertSeeInHtml('PENDING');
    }
}
