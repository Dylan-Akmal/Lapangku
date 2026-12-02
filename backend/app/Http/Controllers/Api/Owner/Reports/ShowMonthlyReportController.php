<?php

namespace App\Http\Controllers\Api\Owner\Reports;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\MonthlyReportRequest;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;

class ShowMonthlyReportController extends Controller
{
    public function __invoke(MonthlyReportRequest $request, ReportService $reports): JsonResponse
    {
        $filters = $request->validated();
        $owner = $request->user();

        $venueId = $filters['venue_id'] ?? null;

        // Tempat milik orang lain diperlakukan seolah tidak ada.
        if ($venueId && ! $owner->venues()->whereKey($venueId)->exists()) {
            abort(404);
        }

        return response()->json([
            'report' => $reports->monthly(
                $owner,
                (int) ($filters['year'] ?? now()->year),
                (int) ($filters['month'] ?? now()->month),
                $venueId,
            ),
        ]);
    }
}