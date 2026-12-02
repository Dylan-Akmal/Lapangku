<?php

namespace App\Http\Controllers\Api\Owner\Reports;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShowSummaryController extends Controller
{
    public function __invoke(Request $request, ReportService $reports): JsonResponse
    {
        $summary = $reports->summary($request->user());

        return response()->json([
            'summary' => [
                'bookings_today' => $summary['bookings_today'],
                'pending_reviews' => $summary['pending_reviews'],
                'revenue_this_month' => $summary['revenue_this_month'],
                'venues_count' => $summary['venues_count'],
                'courts_count' => $summary['courts_count'],
            ],
            'upcoming' => BookingResource::collection($summary['upcoming']),
        ]);
    }
}