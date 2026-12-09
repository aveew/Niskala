<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCampaignRequest;
use App\Http\Requests\Admin\UpdateCampaignRequest;
use App\Http\Requests\Admin\UpdateCampaignStatusRequest;
use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class CampaignController extends Controller
{
    /**
     * Display all campaigns for admin management.
     */
    public function index(): View
    {
        $campaigns = Campaign::query()
            ->withCount([
                'donations as paid_donations_count' => fn (Builder $query): Builder => $query->where('status_pembayaran', Donation::STATUS_PAID),
            ])
            ->latest()
            ->orderByDesc('id')
            ->get();

        return view('admin.campaigns.index', [
            'campaigns' => $campaigns,
        ]);
    }

    /**
     * Display the form for creating a new campaign.
     */
    public function create(): View
    {
        return view('admin.campaigns.create');
    }

    /**
     * Store a newly created campaign in storage.
     */
    public function store(StoreCampaignRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $campaign = Campaign::query()->create([
            'title' => trim($validated['title']),
            'slug' => $this->generateUniqueSlug($validated['title']),
            'description' => trim($validated['description']),
            'target_amount' => $validated['target_amount'],
            'current_amount' => 0,
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('admin.campaigns.index')
            ->with('status', "Campaign \"{$campaign->title}\" berhasil ditambahkan.");
    }

    /**
     * Display the form for editing an existing campaign.
     */
    public function edit(Campaign $campaign): View
    {
        return view('admin.campaigns.edit', [
            'campaign' => $campaign,
        ]);
    }

    /**
     * Update the specified campaign in storage.
     */
    public function update(UpdateCampaignRequest $request, Campaign $campaign): RedirectResponse
    {
        $validated = $request->validated();

        $campaign->update([
            'title' => trim($validated['title']),
            'description' => trim($validated['description']),
            'target_amount' => $validated['target_amount'],
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('admin.campaigns.index')
            ->with('status', "Campaign \"{$campaign->title}\" berhasil diperbarui.");
    }

    /**
     * Toggle or set a campaign's status between active and closed.
     */
    public function updateStatus(UpdateCampaignStatusRequest $request, Campaign $campaign): RedirectResponse
    {
        $newStatus = $request->validated('status');

        $campaign->update([
            'status' => $newStatus,
        ]);

        $statusLabel = $newStatus === Campaign::STATUS_ACTIVE ? 'Aktif' : 'Ditutup (Closed)';

        return redirect()
            ->route('admin.campaigns.index')
            ->with('status', "Status campaign \"{$campaign->title}\" diubah menjadi {$statusLabel}.");
    }

    /**
     * Remove the specified campaign from storage.
     */
    public function destroy(Campaign $campaign): RedirectResponse
    {
        $title = $campaign->title;
        $campaign->delete();

        return redirect()
            ->route('admin.campaigns.index')
            ->with('status', "Campaign \"{$title}\" berhasil dihapus.");
    }

    /**
     * Generate a unique URL slug from the campaign title.
     */
    private function generateUniqueSlug(string $title): string
    {
        $baseSlug = Str::slug($title);

        if ($baseSlug === '') {
            $baseSlug = 'campaign-'.Str::lower(Str::random(6));
        }

        $slug = $baseSlug;
        $counter = 2;

        while (Campaign::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
