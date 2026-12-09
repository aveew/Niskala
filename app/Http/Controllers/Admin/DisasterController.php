<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDisasterEventRequest;
use App\Models\DisasterEvent;
use App\Services\DisasterApiService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

class DisasterController extends Controller
{
    /**
     * Display disaster events from the last 7 days with manual sync and management controls.
     */
    public function index(): View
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

        return view('admin.disasters.index', [
            'disasterEvents' => $disasterEvents,
            'nationalCount' => $nationalCount,
            'internationalCount' => $disasterEvents->count() - $nationalCount,
        ]);
    }

    /**
     * Display the form for creating a manual emergency disaster event.
     */
    public function create(): View
    {
        return view('admin.disasters.create');
    }

    /**
     * Store a manually entered emergency disaster event.
     */
    public function store(StoreDisasterEventRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $eventTime = Carbon::parse($validated['waktu_kejadian'], 'Asia/Jakarta')
            ->setTimezone((string) config('app.timezone', 'UTC'))
            ->startOfSecond();

        $event = DisasterEvent::query()->create([
            'sumber_api' => $validated['sumber_api'],
            'external_id' => 'manual-'.Str::lower(Str::random(12)),
            'nama_bencana' => trim($validated['nama_bencana']),
            'lokasi' => trim($validated['lokasi']),
            'koordinat_lat' => (float) $validated['koordinat_lat'],
            'koordinat_lng' => (float) $validated['koordinat_lng'],
            'waktu_kejadian' => $eventTime,
        ]);

        return redirect()
            ->route('admin.disasters.index')
            ->with('status', "Kejadian darurat \"{$event->nama_bencana}\" berhasil ditambahkan.");
    }

    /**
     * Manually trigger the disaster:fetch Artisan command to sync PetaBencana.id and GDACS.
     */
    public function sync(): RedirectResponse
    {
        $exitCode = Artisan::call('disaster:fetch');
        $outputLines = array_values(array_filter(
            array_map('trim', explode("\n", Artisan::output())),
            fn (string $line): bool => $line !== '',
        ));
        $summary = implode(' | ', $outputLines);

        if ($exitCode !== 0) {
            return redirect()
                ->route('admin.disasters.index')
                ->with('error', $summary !== ''
                    ? "Sinkronisasi API selesai dengan kendala: {$summary}"
                    : 'Sinkronisasi API gagal menghubungi salah satu sumber data.');
        }

        return redirect()
            ->route('admin.disasters.index')
            ->with('status', $summary !== ''
                ? "Sinkronisasi API berhasil: {$summary}"
                : 'Sinkronisasi API PetaBencana.id & GDACS selesai dijalankan.');
    }

    /**
     * Remove a disaster event record from storage.
     */
    public function destroy(DisasterEvent $disasterEvent): RedirectResponse
    {
        $name = $disasterEvent->nama_bencana;
        $disasterEvent->delete();

        return redirect()
            ->route('admin.disasters.index')
            ->with('status', "Data bencana \"{$name}\" berhasil dihapus.");
    }
}
