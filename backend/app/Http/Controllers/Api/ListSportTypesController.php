<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SportTypeResource;
use App\Models\SportType;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListSportTypesController extends Controller
{
    public function __invoke(): AnonymousResourceCollection
    {
        return SportTypeResource::collection(
            SportType::orderBy('name')->get()
        );
    }
}