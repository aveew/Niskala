<?php

namespace App\Mail;

use App\Models\Donation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DonationCreatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 30, 60];

    /**
     * Create a new message instance.
     */
    public function __construct(public Donation $donation)
    {
        $this->afterCommit();
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $receiptNumber = $this->donation->ensureReceiptToken();

        return new Envelope(
            subject: 'Konfirmasi Donasi Niskala - '.$receiptNumber,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $this->donation->loadMissing('campaign');
        $this->donation->ensureReceiptToken();

        return new Content(
            view: 'emails.donations.created',
            with: [
                'donation' => $this->donation,
                'campaign' => $this->donation->campaign,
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
