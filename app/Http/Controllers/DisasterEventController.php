<?php

namespace App\Http\Controllers;

use App\Models\DisasterEvent;
use App\Services\DisasterApiService;
use Illuminate\Contracts\View\View;

class DisasterEventController extends Controller
{
    /**
     * Display the dedicated disaster monitoring page for the last 7 days.
     */
    public function __invoke(): View
    {
        $disasterEvents = DisasterEvent::query()
            ->where('waktu_kejadian', '>=', now()->subDays(7))
            ->latest('waktu_kejadian')
            ->orderByDesc('id')
            ->get();

        $nationalCount = $disasterEvents
            ->filter(fn (DisasterEvent $event): bool => in_array(
                strtolower($event->sumber_api),
                [DisasterApiService::SOURCE_PETABENCANA, DisasterApiService::SOURCE_MANUAL],
                true,
            ))
            ->count();

        $internationalCount = $disasterEvents->count() - $nationalCount;

        return view('bencana.index', [
            'disasterEvents' => $disasterEvents,
            'nationalCount' => $nationalCount,
            'internationalCount' => $internationalCount,
            'lastUpdatedAt' => now()->timezone('Asia/Jakarta'),
        ]);
    }
}
