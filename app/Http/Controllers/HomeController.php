<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\DisasterEvent;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    /**
     * Display the focused Niskala landing page with real-time platform statistics.
     */
    public function __invoke(): View
    {
        $recentDisasterCount = DisasterEvent::query()
            ->where('waktu_kejadian', '>=', now()->subDays(7))
            ->count();

        $activeCampaignCount = Campaign::query()
            ->active()
            ->count();

        return view('welcome', [
            'recentDisasterCount' => $recentDisasterCount,
            'activeCampaignCount' => $activeCampaignCount,
        ]);
    }
}
