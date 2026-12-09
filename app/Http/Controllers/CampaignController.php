<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    /**
     * Allowed public campaign filter statuses.
     *
     * @var array<int, string>
     */
    private const array ALLOWED_STATUS_FILTERS = [
        Campaign::STATUS_ACTIVE,
        Campaign::STATUS_COMPLETED,
        Campaign::STATUS_CLOSED,
        'all',
    ];

    /**
     * Publicly visible campaign statuses (never exposes draft records).
     *
     * @var array<int, string>
     */
    private const array PUBLIC_STATUSES = [
        Campaign::STATUS_ACTIVE,
        Campaign::STATUS_COMPLETED,
        Campaign::STATUS_CLOSED,
    ];

    /**
     * Closed/completed public campaign statuses.
     *
     * @var array<int, string>
     */
    private const array ENDED_STATUSES = [
        Campaign::STATUS_COMPLETED,
        Campaign::STATUS_CLOSED,
    ];

    /**
     * Display public donation campaigns with optional status filter and keyword search.
     */
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $requestedStatus = $request->string('status', Campaign::STATUS_ACTIVE)->toString();
        $status = in_array($requestedStatus, self::ALLOWED_STATUS_FILTERS, true)
            ? $requestedStatus
            : Campaign::STATUS_ACTIVE;

        $campaignsQuery = Campaign::query()
            ->withCount([
                'donations as paid_donations_count' => fn (Builder $query): Builder => $query->where('status_pembayaran', Donation::STATUS_PAID),
            ])
            ->latest()
            ->orderByDesc('id');

        if ($status === Campaign::STATUS_ACTIVE) {
            $campaignsQuery->active();
        } elseif (in_array($status, self::ENDED_STATUSES, true)) {
            $campaignsQuery->whereIn('status', self::ENDED_STATUSES);
        } else {
            $campaignsQuery->whereIn('status', self::PUBLIC_STATUSES);
        }

        if ($search !== '') {
            $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search));
            $pattern = '%'.$escapedSearch.'%';

            $campaignsQuery->where(function (Builder $query) use ($pattern): void {
                $query
                    ->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(description) LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $statusCounts = Campaign::query()
            ->whereIn('status', self::PUBLIC_STATUSES)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $activeCampaignCount = (int) $statusCounts->get(Campaign::STATUS_ACTIVE, 0);
        $completedCampaignCount = (int) $statusCounts->get(Campaign::STATUS_COMPLETED, 0)
            + (int) $statusCounts->get(Campaign::STATUS_CLOSED, 0);

        return view('campaign.index', [
            'campaigns' => $campaignsQuery->get(),
            'search' => $search,
            'status' => $status,
            'activeCampaignCount' => $activeCampaignCount,
            'completedCampaignCount' => $completedCampaignCount,
            'totalPublicCampaignCount' => $activeCampaignCount + $completedCampaignCount,
        ]);
    }

    /**
     * Display the detail page for a single public campaign with recent paid donors and inline donation form.
     */
    public function show(Campaign $campaign): View
    {
        abort_unless(in_array($campaign->status, self::PUBLIC_STATUSES, true), 404);

        $campaign->loadCount([
            'donations as paid_donations_count' => fn (Builder $query): Builder => $query->where('status_pembayaran', Donation::STATUS_PAID),
        ]);

        $recentDonations = $campaign->donations()
            ->where('status_pembayaran', Donation::STATUS_PAID)
            ->latest()
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('campaign.show', [
            'campaign' => $campaign,
            'recentDonations' => $recentDonations,
        ]);
    }
}
