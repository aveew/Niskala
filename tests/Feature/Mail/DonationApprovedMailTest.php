<?php

namespace Tests\Feature\Mail;

use App\Mail\DonationApprovedMail;
use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DonationApprovedMailTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_mailable_is_synchronous_and_renders_nanoid_receipt_number_and_unique_receipt_link(): void
    {
        $this->travelTo('2026-12-05 13:45:00');

        $campaign = Campaign::query()->create([
            'title' => 'Bantuan Gempa Cianjur',
            'slug' => 'bantuan-gempa-cianjur',
            'description' => 'Tenda darurat dan logistik keluarga.',
            'target_amount' => 150000000,
            'status' => Campaign::STATUS_ACTIVE,
        ]);

        $receiptNumber = '051226-7K5X';
        $donation = $campaign->donations()->create([
            'donor_email' => 'donatur.sukses@gmail.com',
            'amount' => 125000,
            'status_pembayaran' => Donation::STATUS_PAID,
            'receipt_token' => $receiptNumber,
        ]);

        $mailable = new DonationApprovedMail($donation);

        $this->assertNotInstanceOf(ShouldQueue::class, $mailable);
        $mailable->assertHasSubject('Bukti Donasi Lunas (PAID) - '.$receiptNumber);
        $mailable->assertSeeInHtml('Terima Kasih');
        $mailable->assertSeeInHtml('Nomor Bukti Donasi');
        $mailable->assertSeeInHtml($receiptNumber);
        $mailable->assertDontSeeInHtml('DONATION-'.$donation->id);
        $mailable->assertDontSeeInHtml('(#'.$donation->id.')');
        $mailable->assertSeeInHtml('donatur.sukses@gmail.com');
        $mailable->assertSeeInHtml('Bantuan Gempa Cianjur');
        $mailable->assertSeeInHtml('Rp 125.000');
        $mailable->assertSeeInHtml('PAID');
        $mailable->assertSeeInHtml('05 Dec 2026, 20:45 WIB');
        $mailable->assertSeeInHtml(route('donation.receipt', $receiptNumber));
        $mailable->assertSeeInHtml('Lihat Kuitansi Digital Resmi');
    }
}
