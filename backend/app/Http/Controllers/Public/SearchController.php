<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\Search\PublicSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The data endpoint behind the global search modal — never a rendered
 * page. Public, unauthenticated, and scoped entirely by
 * PublicSearchService's own visibility rules.
 */
class SearchController extends Controller
{
    public function results(Request $request, PublicSearchService $service): JsonResponse
    {
        $term = (string) $request->query('q', '');

        return response()->json([
            'query' => $term,
            'groups' => $service->search($term),
        ]);
    }
}
