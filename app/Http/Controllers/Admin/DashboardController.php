<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\DisasterEvent;
use App\Models\Donation;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    /**
     * Display the modern analytics administrator dashboard powered by live database records.
     */
    public function index(): View
    {
        $now = now();

        $startOfMonth = $now->copy()->startOfMonth();
        $endOfMonth = $now->copy()->endOfMonth();
        $prevMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $startOfYear = $now->copy()->startOfYear();
        $endOfYear = $now->copy()->endOfYear();
        $prevYearStart = $now->copy()->subYear()->startOfYear();
        $prevYearEnd = $now->copy()->subYear()->endOfYear();

        $monthlyIncome = (float) Donation::query()
            ->where('status_pembayaran', Donation::STATUS_PAID)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $previousMonthIncome = (float) Donation::query()
            ->where('status_pembayaran', Donation::STATUS_PAID)
            ->whereBetween('created_at', [$prevMonthStart, $prevMonthEnd])
            ->sum('amount');

        $yearlyIncome = (float) Donation::query()
            ->where('status_pembayaran', Donation::STATUS_PAID)
            ->whereBetween('created_at', [$startOfYear, $endOfYear])
            ->sum('amount');

        $previousYearIncome = (float) Donation::query()
            ->where('status_pembayaran', Donation::STATUS_PAID)
            ->whereBetween('created_at', [$prevYearStart, $prevYearEnd])
            ->sum('amount');

        $paidDonationsCount = Donation::query()
            ->where('status_pembayaran', Donation::STATUS_PAID)
            ->count();

        $thisMonthPaidCount = Donation::query()
            ->where('status_pembayaran', Donation::STATUS_PAID)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->count();

        $previousMonthPaidCount = Donation::query()
            ->where('status_pembayaran', Donation::STATUS_PAID)
            ->whereBetween('created_at', [$prevMonthStart, $prevMonthEnd])
            ->count();

        $activeCampaignCount = Campaign::query()->active()->count();
        $totalCampaignCount = Campaign::query()->count();

        $thisMonthActiveCampaigns = Campaign::query()
            ->active()
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->count();

        $previousMonthActiveCampaigns = Campaign::query()
            ->active()
            ->whereBetween('created_at', [$prevMonthStart, $prevMonthEnd])
            ->count();

        $recentDisasterCount = DisasterEvent::query()
            ->where('waktu_kejadian', '>=', $now->copy()->subDays(7))
            ->count();

        // Single query fetching paid donation timestamps, amounts, and emails for income & donor charts (last 6 years covers 5-year + comparison window).
        $analyticsWindowStart = $now->copy()->subYears(5)->startOfYear();
        $paidDonationsPool = Donation::query()
            ->where('status_pembayaran', Donation::STATUS_PAID)
            ->where('created_at', '>=', $analyticsWindowStart)
            ->get(['amount', 'donor_email', 'created_at']);

        $chartAnalytics = [
            'week' => $this->buildWeeklyAnalytics($paidDonationsPool, $now),
            'month' => $this->buildMonthlyAnalytics($paidDonationsPool, $now),
            'year' => $this->buildYearlyAnalytics($paidDonationsPool, $now),
        ];

        $recentDonations = Donation::query()
            ->with('campaign:id,title,slug')
            ->latest()
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'monthlyIncome' => $monthlyIncome,
            'monthlyIncomeTrend' => $this->calculateTrendPercent($monthlyIncome, $previousMonthIncome),
            'yearlyIncome' => $yearlyIncome,
            'yearlyIncomeTrend' => $this->calculateTrendPercent($yearlyIncome, $previousYearIncome),
            'paidDonationsCount' => $paidDonationsCount,
            'paidDonationsTrend' => $this->calculateTrendPercent((float) $thisMonthPaidCount, (float) $previousMonthPaidCount),
            'activeCampaignCount' => $activeCampaignCount,
            'activeCampaignTrend' => $this->calculateTrendPercent((float) $thisMonthActiveCampaigns, (float) $previousMonthActiveCampaigns),
            'totalCampaignCount' => $totalCampaignCount,
            'recentDisasterCount' => $recentDisasterCount,
            'chartAnalytics' => $chartAnalytics,
            'recentDonations' => $recentDonations,
            'currentMonthLabel' => $now->copy()->locale('id')->translatedFormat('F Y'),
            'currentYearLabel' => $now->format('Y'),
        ]);
    }

    /**
     * Build 7-day rolling analytics buckets for all three dashboard charts.
     *
     * @param  Collection<int, Donation>  $donations
     * @return array<string, mixed>
     */
    private function buildWeeklyAnalytics(Collection $donations, Carbon $now): array
    {
        $categories = [];
        $currentRanges = [];
        $previousRanges = [];

        for ($offset = 6; $offset >= 0; $offset--) {
            $day = $now->copy()->subDays($offset);
            $prevDay = $day->copy()->subDays(7);

            $categories[] = $day->copy()->locale('id')->translatedFormat('D, d M');
            $currentRanges[] = [$day->copy()->startOfDay(), $day->copy()->endOfDay()];
            $previousRanges[] = [$prevDay->copy()->startOfDay(), $prevDay->copy()->endOfDay()];
        }

        return $this->aggregateBucketRanges(
            $donations,
            $categories,
            $currentRanges,
            $previousRanges,
            'vs 7 hari sebelumnya',
        );
    }

    /**
     * Build 6-month rolling analytics buckets with year-over-year comparison.
     *
     * @param  Collection<int, Donation>  $donations
     * @return array<string, mixed>
     */
    private function buildMonthlyAnalytics(Collection $donations, Carbon $now): array
    {
        $categories = [];
        $currentRanges = [];
        $previousRanges = [];

        for ($offset = 5; $offset >= 0; $offset--) {
            $month = $now->copy()->subMonthsNoOverflow($offset);
            $prevYearMonth = $month->copy()->subYear();

            $categories[] = $month->copy()->locale('id')->translatedFormat('M Y');
            $currentRanges[] = [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()];
            $previousRanges[] = [$prevYearMonth->copy()->startOfMonth(), $prevYearMonth->copy()->endOfMonth()];
        }

        return $this->aggregateBucketRanges(
            $donations,
            $categories,
            $currentRanges,
            $previousRanges,
            'vs periode sama tahun lalu',
        );
    }

    /**
     * Build 5-year annual analytics buckets with prior-year comparison.
     *
     * @param  Collection<int, Donation>  $donations
     * @return array<string, mixed>
     */
    private function buildYearlyAnalytics(Collection $donations, Carbon $now): array
    {
        $categories = [];
        $currentRanges = [];
        $previousRanges = [];

        for ($offset = 4; $offset >= 0; $offset--) {
            $yearDate = $now->copy()->subYears($offset);
            $prevYearDate = $yearDate->copy()->subYear();

            $categories[] = $yearDate->format('Y');
            $currentRanges[] = [$yearDate->copy()->startOfYear(), $yearDate->copy()->endOfYear()];
            $previousRanges[] = [$prevYearDate->copy()->startOfYear(), $prevYearDate->copy()->endOfYear()];
        }

        return $this->aggregateBucketRanges(
            $donations,
            $categories,
            $currentRanges,
            $previousRanges,
            'vs tahun sebelumnya',
        );
    }

    /**
     * Aggregate income comparison and donor/transaction series across time buckets for paid donations.
     *
     * @param  Collection<int, Donation>  $paidDonations
     * @param  list<string>  $categories
     * @param  list<array{0: Carbon, 1: Carbon}>  $currentRanges
     * @param  list<array{0: Carbon, 1: Carbon}>  $previousRanges
     * @return array<string, mixed>
     */
    private function aggregateBucketRanges(
        Collection $paidDonations,
        array $categories,
        array $currentRanges,
        array $previousRanges,
        string $comparisonLabel,
    ): array {
        $paidCounts = [];
        $currentIncome = [];
        $previousIncome = [];
        $uniqueDonorCounts = [];
        $overallPaidEmails = [];

        foreach ($currentRanges as $index => [$start, $end]) {
            $bucketPaid = $paidDonations->filter(
                fn (Donation $donation): bool => $donation->created_at !== null
                    && $donation->created_at->betweenIncluded($start, $end),
            );

            $paidCounts[] = $bucketPaid->count();
            $currentIncome[] = round((float) $bucketPaid->sum('amount'), 2);

            $bucketUniqueEmails = $bucketPaid
                ->pluck('donor_email')
                ->filter(fn (mixed $email): bool => is_string($email) && trim($email) !== '')
                ->map(fn (string $email): string => mb_strtolower(trim($email)))
                ->unique()
                ->values();

            $uniqueDonorCounts[] = $bucketUniqueEmails->count();

            foreach ($bucketUniqueEmails as $email) {
                $overallPaidEmails[$email] = true;
            }

            [$prevStart, $prevEnd] = $previousRanges[$index];
            $prevPaidAmount = (float) $paidDonations
                ->filter(
                    fn (Donation $donation): bool => $donation->created_at !== null
                        && $donation->created_at->betweenIncluded($prevStart, $prevEnd),
                )
                ->sum('amount');

            $previousIncome[] = round($prevPaidAmount, 2);
        }

        $totalPaidTransactions = array_sum($paidCounts);
        $currentIncomeTotal = round((float) array_sum($currentIncome), 2);
        $previousIncomeTotal = round((float) array_sum($previousIncome), 2);
        $incomeGrowthPercent = $this->calculateTrendPercent($currentIncomeTotal, $previousIncomeTotal);

        $totalUniqueDonors = count($overallPaidEmails);
        $averageDonation = $totalPaidTransactions > 0
            ? round($currentIncomeTotal / $totalPaidTransactions, 0)
            : 0.0;

        return [
            'categories' => $categories,
            'income' => [
                'current' => $currentIncome,
                'previous' => $previousIncome,
                'current_total' => $currentIncomeTotal,
                'previous_total' => $previousIncomeTotal,
                'growth_percent' => $incomeGrowthPercent,
                'comparison_label' => $comparisonLabel,
            ],
            'donors' => [
                'paid_transactions' => $paidCounts,
                'unique_donors' => $uniqueDonorCounts,
                'total_transactions' => $totalPaidTransactions,
                'total_unique_donors' => $totalUniqueDonors,
                'average_donation' => $averageDonation,
            ],
        ];
    }

    /**
     * Calculate rounded percentage growth between a current and previous metric value.
     */
    private function calculateTrendPercent(float $current, float $previous): int
    {
        if ($previous <= 0.0) {
            return $current > 0.0 ? 100 : 0;
        }

        return (int) round((($current - $previous) / $previous) * 100);
    }
}
