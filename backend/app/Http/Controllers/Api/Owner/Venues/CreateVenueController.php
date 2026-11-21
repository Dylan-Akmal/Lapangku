<?php

namespace App\Http\Controllers\Api\Owner\Venues;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\VenueRequest;
use App\Http\Resources\VenueResource;
use App\Models\Venue;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class CreateVenueController extends Controller
{
    public function __invoke(VenueRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['slug'] = $this->uniqueSlug($data['name']);

        $venue = $request->user()->venues()->create($data)->refresh();

        return response()->json([
            'venue' => new VenueResource($venue),
        ], 201);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'tempat';
        $slug = $base;
        $counter = 2;

        while (Venue::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}