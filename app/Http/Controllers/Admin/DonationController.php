<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\DonationApprovedMail;
use App\Models\Campaign;
use App\Models\Donation;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class DonationController extends Controller
{
    /**
     * Allowed payment status filter values.
     *
     * @var array<int, string>
     */
    private const array ALLOWED_STATUSES = [
        'all',
        Donation::STATUS_PAID,
        Donation::STATUS_PENDING,
    ];

    /**
     * Display all donation transactions with payment status filtering.
     */
    public function index(Request $request): View
    {
        $requestedStatus = strtolower(trim($request->string('status', 'all')->toString()));
        $status = in_array($requestedStatus, self::ALLOWED_STATUSES, true)
            ? $requestedStatus
            : 'all';

        $donationsQuery = Donation::query()
            ->with('campaign:id,title,slug')
            ->latest()
            ->orderByDesc('id');

        if ($status !== 'all') {
            $donationsQuery->where('status_pembayaran', $status);
        }

        $statusTotals = Donation::query()
            ->selectRaw('status_pembayaran, COUNT(*) as aggregate')
            ->groupBy('status_pembayaran')
            ->pluck('aggregate', 'status_pembayaran');

        $allCount = (int) $statusTotals->sum();
        $paidCount = (int) $statusTotals->get(Donation::STATUS_PAID, 0);
        $pendingCount = (int) $statusTotals->get(Donation::STATUS_PENDING, 0);

        return view('admin.donations.index', [
            'donations' => $donationsQuery->paginate(20)->withQueryString(),
            'status' => $status,
            'allCount' => $allCount,
            'paidCount' => $paidCount,
            'pendingCount' => $pendingCount,
        ]);
    }

    /**
     * Manually mark a donation as paid, atomically increment the campaign's collected amount once,
     * and send an instant official receipt email to the donor.
     */
    public function markAsPaid(Donation $donation): RedirectResponse
    {
        $approvedDonation = DB::transaction(function () use ($donation): ?Donation {
            $lockedDonation = Donation::query()
                ->whereKey($donation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedDonation->status_pembayaran === Donation::STATUS_PAID) {
                return null;
            }

            if (! Donation::hasValidReceiptTokenFormat($lockedDonation->receipt_token)) {
                $lockedDonation->receipt_token = Donation::generateReceiptToken($lockedDonation->created_at ?? now());
            }

            $lockedDonation->status_pembayaran = Donation::STATUS_PAID;
            $lockedDonation->save();

            Campaign::query()
                ->whereKey($lockedDonation->campaign_id)
                ->increment('current_amount', $lockedDonation->amount);

            return $lockedDonation;
        });

        if ($approvedDonation === null) {
            $receiptNumber = $donation->ensureReceiptToken();

            return back()->with('status', "Donasi {$receiptNumber} sudah berstatus paid sebelumnya.");
        }

        $approvedDonation->loadMissing('campaign');
        $receiptNumber = $approvedDonation->ensureReceiptToken();

        try {
            Mail::to($approvedDonation->donor_email)->send(new DonationApprovedMail($approvedDonation));

            Log::info('Donasi terverifikasi PAID', [
                'source' => 'admin_manual',
                'donation_id' => $approvedDonation->id,
                'receipt_token' => $receiptNumber,
                'campaign_id' => $approvedDonation->campaign_id,
                'amount' => $approvedDonation->amount,
                'donor_email' => $approvedDonation->donor_email,
                'email_status' => 'sent',
            ]);
        } catch (Exception $e) {
            Log::error('Failed to send donation receipt email on manual admin approval.', [
                'source' => 'admin_manual',
                'donation_id' => $approvedDonation->id,
                'receipt_token' => $receiptNumber,
                'campaign_id' => $approvedDonation->campaign_id,
                'amount' => $approvedDonation->amount,
                'donor_email' => $approvedDonation->donor_email,
                'email_status' => 'failed',
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);

            return back()
                ->with(
                    'status',
                    'Donasi '.$receiptNumber.' berhasil ditandai sebagai paid dan saldo campaign diperbarui.',
                )
                ->with(
                    'error',
                    'Gagal mengirim email bukti donasi ke '.$approvedDonation->donor_email.': '.$e->getMessage(),
                );
        }

        return back()->with(
            'status',
            'Donasi '.$receiptNumber.' berhasil ditandai sebagai paid, saldo campaign diperbarui, dan notifikasi telah dikirim ke '.$approvedDonation->donor_email,
        );
    }
}
