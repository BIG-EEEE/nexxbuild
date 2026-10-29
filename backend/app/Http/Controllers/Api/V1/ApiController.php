<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class ApiController extends Controller
{
    public const MAX_PER_PAGE = 50;

    /**
     * { data: [...], meta: { page, per_page, total } } (docs/API-CONTRACT.md).
     *
     * @param  Builder<*>  $query
     * @param  class-string<JsonResource>  $resource
     */
    protected function paginated(Request $request, Builder $query, string $resource): JsonResponse
    {
        $input = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ]);

        $page = $query->paginate(
            perPage: (int) ($input['per_page'] ?? self::MAX_PER_PAGE),
            page: (int) ($input['page'] ?? 1),
        );

        return response()->json([
            'data' => $resource::collection($page->getCollection())->resolve($request),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    /** @param  array<string, mixed>|list<mixed>  $data */
    protected function item(array $data): JsonResponse
    {
        return response()->json(['data' => $data]);
    }
}
