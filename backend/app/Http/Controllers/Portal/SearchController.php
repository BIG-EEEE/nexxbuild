<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Services\Search\PortalSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * One search surface, scoped per user inside PortalSearchService — no
 * `permission:` route gate here, since a Client and a Developer and a
 * Super Admin all legitimately search, just over very different data
 * (M12.1). Data endpoint only, never a rendered page — search is a modal
 * interaction, not a destination.
 */
class SearchController extends Controller
{
    public function results(Request $request, PortalSearchService $service): JsonResponse
    {
        $term = (string) $request->query('q', '');

        return response()->json([
            'query' => $term,
            'groups' => $service->search($request->user(), $term),
        ]);
    }
}
