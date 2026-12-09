<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class DonationApiController extends Controller
{
    /**
     * Display the latest donation transactions for authenticated administrators.
     */
    public function index(): JsonResponse
    {
        $donations = Donation::query()
            ->with('campaign:id,title,slug')
            ->latest()
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json($donations, Response::HTTP_OK);
    }
}
