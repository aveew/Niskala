<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDonationRequest;
use App\Mail\DonationCreatedMail;
use App\Models\Donation;
use App\Services\MidtransService;
use Hidehalo\Nanoid\Client;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class DonationController extends Controller
{
    /**
     * Store a newly created guest donation, generate a DDMMYY-NanoID receipt token and Midtrans Snap token, and queue confirmation mail.
     */
    public function store(StoreDonationRequest $request, MidtransService $midtransService): JsonResponse
    {
        $validated = $request->safe()->only([
            'campaign_id',
            'donor_email',
            'amount',
        ]);

        $nanoidClient = new Client;
        $datePrefix = now()->format('dmy');

        do {
            $receiptToken = $datePrefix.'-'.$nanoidClient->formattedId(
                '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ',
                4,
            );
        } while (Donation::query()->where('receipt_token', $receiptToken)->exists());

        $donation = Donation::query()->create([
            'campaign_id' => $validated['campaign_id'],
            'donor_email' => $validated['donor_email'],
            'amount' => $validated['amount'],
            'status_pembayaran' => Donation::STATUS_PENDING,
            'receipt_token' => $receiptToken,
        ]);

        try {
            $snapToken = $midtransService->createSnapToken($donation);
            $donation->update(['snap_token' => $snapToken]);
        } catch (Throwable $exception) {
            $donation->delete();

            Log::error('Failed to generate Midtrans Snap token for donation.', [
                'donation_id' => $donation->id,
                'receipt_token' => $donation->receipt_token,
                'campaign_id' => $donation->campaign_id,
                'amount' => $donation->amount,
                'message' => $exception->getMessage(),
                'exception' => $exception,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menghubungi payment gateway Midtrans. Silakan coba lagi.',
            ], Response::HTTP_BAD_GATEWAY);
        }

        Log::info('Donasi baru dibuat', [
            'donation_id' => $donation->id,
            'receipt_token' => $donation->receipt_token,
            'campaign_id' => $donation->campaign_id,
            'amount' => $donation->amount,
        ]);

        Mail::to($donation->donor_email)->queue(new DonationCreatedMail($donation));

        return response()->json([
            'status' => 'success',
            'message' => 'Donasi berhasil dibuat dan menunggu pembayaran.',
            'snap_token' => $snapToken,
            'data' => [
                'id' => $donation->id,
                'receipt_token' => $donation->receipt_token,
                'campaign_id' => $donation->campaign_id,
                'donor_email' => $donation->donor_email,
                'amount' => $donation->amount,
                'status_pembayaran' => $donation->status_pembayaran,
                'snap_token' => $donation->snap_token,
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * Display the public digital receipt page for a unique donation receipt token.
     */
    public function receipt(string $receiptToken): View
    {
        $donation = Donation::query()
            ->with('campaign')
            ->where('receipt_token', $receiptToken)
            ->firstOrFail();

        return view('donations.receipt', [
            'donation' => $donation,
            'campaign' => $donation->campaign,
        ]);
    }
}
