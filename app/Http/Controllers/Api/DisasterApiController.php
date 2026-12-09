<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DisasterEvent;
use App\Services\DisasterApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DisasterApiController extends Controller
{
    /**
     * Display disaster events from the last 7 days with optional source filtering.
     */
    public function index(Request $request): JsonResponse
    {
        $source = strtolower(trim($request->string('source')->toString()));

        $query = DisasterEvent::query()
            ->where('waktu_kejadian', '>=', now()->subDays(7))
            ->latest('waktu_kejadian')
            ->orderByDesc('id');

        if ($source !== '') {
            $allowedSources = [
                DisasterApiService::SOURCE_PETABENCANA,
                DisasterApiService::SOURCE_GDACS,
                DisasterApiService::SOURCE_MANUAL,
            ];

            if (in_array($source, $allowedSources, true)) {
                $query->where('sumber_api', $source);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return response()->json([
            'data' => $query->get(),
        ], Response::HTTP_OK);
    }
}
