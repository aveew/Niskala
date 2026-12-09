<?php

namespace App\Http\Controllers;

use App\Mail\DonationApprovedMail;
use App\Models\Campaign;
use App\Models\Donation;
use App\Services\MidtransService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Response;

class MidtransWebhookController extends Controller
{
    /**
     * Handle incoming Midtrans payment notification webhooks.
     */
    public function __invoke(Request $request, MidtransService $midtransService): JsonResponse
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signatureKey = (string) $request->input('signature_key', '');
        $transactionStatus = (string) $request->input('transaction_status', '');
        $fraudStatus = $request->filled('fraud_status')
            ? (string) $request->input('fraud_status')
            : null;

        if (! $midtransService->isValidSignature($orderId, $statusCode, $grossAmount, $signatureKey)) {
            Log::warning('Rejected Midtrans webhook with invalid signature.', [
                'order_id' => $orderId,
                'status_code' => $statusCode,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Invalid Midtrans signature.',
            ], Response::HTTP_FORBIDDEN);
        }

        $donationId = $midtransService->extractDonationId($orderId);

        if ($donationId === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Donation not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $newStatus = $midtransService->resolvePaymentStatus($transactionStatus, $fraudStatus);

        /** @var array{donation: ?Donation, transitioned_to_paid: bool} $result */
        $result = DB::transaction(function () use ($donationId, $newStatus): array {
            $donation = Donation::query()
                ->whereKey($donationId)
                ->lockForUpdate()
                ->first();

            if ($donation === null) {
                return [
                    'donation' => null,
                    'transitioned_to_paid' => false,
                ];
            }

            if ($donation->status_pembayaran === Donation::STATUS_PAID) {
                return [
                    'donation' => $donation,
                    'transitioned_to_paid' => false,
                ];
            }

            $updates = [
                'status_pembayaran' => $newStatus,
            ];

            if (
                $newStatus === Donation::STATUS_PAID
                && ! Donation::hasValidReceiptTokenFormat($donation->receipt_token)
            ) {
                $updates['receipt_token'] = Donation::generateReceiptToken($donation->created_at ?? now());
            }

            $donation->update($updates);

            $transitionedToPaid = $newStatus === Donation::STATUS_PAID;

            if ($transitionedToPaid) {
                Campaign::query()
                    ->whereKey($donation->campaign_id)
                    ->increment('current_amount', (float) $donation->amount);
            }

            return [
                'donation' => $donation,
                'transitioned_to_paid' => $transitionedToPaid,
            ];
        });

        $updatedDonation = $result['donation'];

        if ($updatedDonation === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Donation not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        if ($result['transitioned_to_paid']) {
            $updatedDonation->loadMissing('campaign');

            try {
                Mail::to($updatedDonation->donor_email)->send(new DonationApprovedMail($updatedDonation));

                Log::info('Donasi terverifikasi PAID', [
                    'source' => 'midtrans_webhook',
                    'donation_id' => $updatedDonation->id,
                    'receipt_token' => $updatedDonation->receipt_token,
                    'campaign_id' => $updatedDonation->campaign_id,
                    'amount' => $updatedDonation->amount,
                    'donor_email' => $updatedDonation->donor_email,
                    'email_status' => 'sent',
                ]);
            } catch (Exception $e) {
                Log::error('Failed to send donation receipt email from Midtrans webhook.', [
                    'source' => 'midtrans_webhook',
                    'donation_id' => $updatedDonation->id,
                    'receipt_token' => $updatedDonation->receipt_token,
                    'donor_email' => $updatedDonation->donor_email,
                    'email_status' => 'failed',
                    'message' => $e->getMessage(),
                    'exception' => $e,
                ]);
            }
        }

        return response()->json([
            'status' => 'ok',
            'data' => [
                'id' => $updatedDonation->id,
                'status_pembayaran' => $updatedDonation->status_pembayaran,
            ],
        ]);
    }
}
