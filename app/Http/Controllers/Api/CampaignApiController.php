<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCampaignRequest;
use App\Http\Requests\Admin\UpdateCampaignRequest;
use App\Models\Campaign;
use App\Models\Donation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CampaignApiController extends Controller
{
    /**
     * Display a listing of public campaigns.
     */
    public function index(): JsonResponse
    {
        $campaigns = Campaign::query()
            ->whereIn('status', [
                Campaign::STATUS_ACTIVE,
                Campaign::STATUS_COMPLETED,
                Campaign::STATUS_CLOSED,
            ])
            ->withCount([
                'donations as paid_donations_count' => fn (Builder $query): Builder => $query->where('status_pembayaran', Donation::STATUS_PAID),
            ])
            ->latest()
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $campaigns,
        ], Response::HTTP_OK);
    }

    /**
     * Display the specified campaign by ID.
     */
    public function show(int $id): JsonResponse
    {
        $campaign = Campaign::query()
            ->withCount([
                'donations as paid_donations_count' => fn (Builder $query): Builder => $query->where('status_pembayaran', Donation::STATUS_PAID),
            ])
            ->findOrFail($id);

        return response()->json([
            'data' => $campaign,
        ], Response::HTTP_OK);
    }

    /**
     * Store a newly created campaign in storage.
     */
    public function store(StoreCampaignRequest $request): JsonResponse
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

        return response()->json([
            'message' => 'Campaign berhasil dibuat.',
            'data' => $campaign,
        ], Response::HTTP_CREATED);
    }

    /**
     * Update the specified campaign in storage.
     */
    public function update(UpdateCampaignRequest $request, int $id): JsonResponse
    {
        $campaign = Campaign::query()->findOrFail($id);
        $validated = $request->validated();

        $campaign->update([
            'title' => trim($validated['title']),
            'description' => trim($validated['description']),
            'target_amount' => $validated['target_amount'],
            'status' => $validated['status'],
        ]);

        return response()->json([
            'message' => 'Campaign berhasil diperbarui.',
            'data' => $campaign->fresh(),
        ], Response::HTTP_OK);
    }

    /**
     * Remove the specified campaign from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $campaign = Campaign::query()->findOrFail($id);
        $campaign->delete();

        return response()->json([
            'message' => 'Campaign berhasil dihapus.',
        ], Response::HTTP_OK);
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
