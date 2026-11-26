<?php

namespace App\Http\Controllers\Api\Owner\Closures;

use App\Http\Controllers\Controller;
use App\Models\CourtClosure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeleteClosureController extends Controller
{
    public function __invoke(Request $request, int $closure): JsonResponse
    {
        $closure = CourtClosure::ownedBy($request->user())->findOrFail($closure);

        $closure->delete();

        return response()->json(['message' => 'Penutupan berhasil dihapus.']);
    }
}