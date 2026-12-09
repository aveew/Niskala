<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\Donation;
use App\Services\FormalExcelReportExporter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public const string REPORT_TYPE_MONTHLY = 'monthly';

    public const string REPORT_TYPE_YEARLY = 'yearly';

    /**
     * Indonesian month names indexed by 1..12.
     *
     * @var array<int, string>
     */
    private const array MONTH_OPTIONS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Display the financial income report with monthly/yearly and campaign filters.
     */
    public function index(Request $request): View
    {
        $filters = $this->resolveFilters($request);
        $campaigns = Campaign::query()
            ->orderBy('title')
            ->get(['id', 'title', 'slug']);

        $selectedCampaign = $filters['campaign_id'] !== null
            ? $campaigns->firstWhere('id', $filters['campaign_id'])
            : null;

        $donations = $this->buildPaidDonationsQuery($filters)->get();

        $totalIncome = (float) $donations->sum('amount');
        $transactionCount = $donations->count();

        $exportParams = array_filter([
            'type' => $filters['type'],
            'year' => $filters['year'],
            'month' => $filters['type'] === self::REPORT_TYPE_MONTHLY ? $filters['month'] : null,
            'campaign_id' => $filters['campaign_id'],
        ], fn (mixed $value): bool => $value !== null);

        return view('admin.reports.index', [
            'donations' => $donations,
            'campaigns' => $campaigns,
            'selectedCampaign' => $selectedCampaign,
            'reportType' => $filters['type'],
            'selectedYear' => $filters['year'],
            'selectedMonth' => $filters['month'],
            'selectedCampaignId' => $filters['campaign_id'],
            'periodLabel' => $filters['period_label'],
            'monthOptions' => self::MONTH_OPTIONS,
            'yearOptions' => $this->availableYears($filters['year']),
            'totalIncome' => $totalIncome,
            'transactionCount' => $transactionCount,
            'exportUrl' => route('admin.reports.export', $exportParams),
            'generatedAtWib' => now()->timezone('Asia/Jakarta'),
        ]);
    }

    /**
     * Download a formally styled corporate Excel (.xlsx) report matching the selected filters.
     */
    public function exportExcel(Request $request, FormalExcelReportExporter $exporter): Response
    {
        $filters = $this->resolveFilters($request);
        $query = $this->buildPaidDonationsQuery($filters);

        $periodKind = $filters['type'] === self::REPORT_TYPE_YEARLY ? 'tahunan' : 'bulanan';
        $campaignSuffix = $filters['campaign_id'] !== null ? "-campaign-{$filters['campaign_id']}" : '';
        $filename = "laporan-donasi-niskala-{$periodKind}-{$filters['period_slug']}{$campaignSuffix}.xlsx";

        $rows = [];
        $totalIncome = 0.0;

        foreach ($query->cursor() as $donation) {
            $amount = (float) $donation->amount;
            $totalIncome += $amount;

            $dateWib = $donation->created_at?->copy()
                ->timezone('Asia/Jakarta')
                ->format('Y-m-d H:i:s') ?? '';

            $rows[] = [
                'date' => $dateWib,
                'transaction_id' => $donation->receipt_token ?: 'DONATION-'.$donation->id,
                'campaign' => $donation->campaign?->title ?? 'Campaign #'.$donation->campaign_id,
                'donor_email' => (string) $donation->donor_email,
                'amount' => $amount,
            ];
        }

        $workbookBinary = $exporter->buildWorkbook($rows, $totalIncome);

        return response($workbookBinary, Response::HTTP_OK, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($workbookBinary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Resolve and sanitize incoming report filter parameters with safe defaults.
     *
     * @return array{
     *     type: string,
     *     year: int,
     *     month: int,
     *     campaign_id: ?int,
     *     period_start: Carbon,
     *     period_end: Carbon,
     *     period_label: string,
     *     period_slug: string,
     * }
     */
    private function resolveFilters(Request $request): array
    {
        $now = now();
        $appTimezone = (string) config('app.timezone', 'UTC');

        $requestedType = strtolower(trim($request->string('type', self::REPORT_TYPE_MONTHLY)->toString()));
        $type = in_array($requestedType, [self::REPORT_TYPE_MONTHLY, self::REPORT_TYPE_YEARLY], true)
            ? $requestedType
            : self::REPORT_TYPE_MONTHLY;

        $rawYear = $request->integer('year', $now->year);
        $year = ($rawYear >= 2020 && $rawYear <= ($now->year + 1)) ? $rawYear : $now->year;

        $rawMonth = $request->integer('month', $now->month);
        $month = ($rawMonth >= 1 && $rawMonth <= 12) ? $rawMonth : $now->month;

        $rawCampaignId = trim($request->string('campaign_id', '')->toString());
        $campaignId = ($rawCampaignId !== '' && $rawCampaignId !== 'all' && ctype_digit($rawCampaignId) && (int) $rawCampaignId > 0)
            ? (int) $rawCampaignId
            : null;

        if ($type === self::REPORT_TYPE_YEARLY) {
            $periodStart = Carbon::create($year, 1, 1, 0, 0, 0, $appTimezone)->startOfYear();
            $periodEnd = $periodStart->copy()->endOfYear();
            $periodLabel = "Tahun {$year}";
            $periodSlug = sprintf('%04d', $year);
        } else {
            $periodStart = Carbon::create($year, $month, 1, 0, 0, 0, $appTimezone)->startOfMonth();
            $periodEnd = $periodStart->copy()->endOfMonth();
            $monthName = self::MONTH_OPTIONS[$month] ?? $periodStart->format('F');
            $periodLabel = "{$monthName} {$year}";
            $periodSlug = sprintf('%04d-%02d', $year, $month);
        }

        return [
            'type' => $type,
            'year' => $year,
            'month' => $month,
            'campaign_id' => $campaignId,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'period_label' => $periodLabel,
            'period_slug' => $periodSlug,
        ];
    }

    /**
     * Build the filtered Eloquent query for verified paid donations only.
     *
     * @param  array{
     *     type: string,
     *     year: int,
     *     month: int,
     *     campaign_id: ?int,
     *     period_start: Carbon,
     *     period_end: Carbon,
     *     period_label: string,
     *     period_slug: string,
     * }  $filters
     * @return Builder<Donation>
     */
    private function buildPaidDonationsQuery(array $filters): Builder
    {
        $query = Donation::query()
            ->with('campaign:id,title,slug')
            ->where('status_pembayaran', Donation::STATUS_PAID)
            ->whereBetween('created_at', [$filters['period_start'], $filters['period_end']])
            ->latest('created_at')
            ->orderByDesc('id');

        if ($filters['campaign_id'] !== null) {
            $query->where('campaign_id', $filters['campaign_id']);
        }

        return $query;
    }

    /**
     * Compute descending year options covering recent years and existing donation history.
     *
     * @return list<int>
     */
    private function availableYears(int $selectedYear): array
    {
        $currentYear = now()->year;
        $oldestTimestamp = Donation::query()->min('created_at');
        $oldestYear = $oldestTimestamp !== null
            ? Carbon::parse((string) $oldestTimestamp)->year
            : $currentYear;

        $minYear = min($currentYear - 4, $oldestYear, $selectedYear);
        $maxYear = max($currentYear, $selectedYear);

        return range($maxYear, $minYear);
    }
}
