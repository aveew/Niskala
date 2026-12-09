<?php

namespace App\Mail;

use App\Models\Donation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DonationApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(public Donation $donation) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $receiptNumber = $this->donation->ensureReceiptToken();

        return new Envelope(
            subject: 'Bukti Donasi Lunas (PAID) - '.$receiptNumber,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $this->donation->loadMissing('campaign');
        $receiptNumber = $this->donation->ensureReceiptToken();

        $verifiedAt = ($this->donation->updated_at ?? now())
            ->copy()
            ->timezone('Asia/Jakarta');

        return new Content(
            view: 'emails.donation-approved',
            with: [
                'donation' => $this->donation,
                'campaign' => $this->donation->campaign,
                'receiptNumber' => $receiptNumber,
                'verifiedAtWib' => $verifiedAt->format('d M Y, H:i').' WIB',
                'receiptUrl' => route('donation.receipt', $receiptNumber),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
