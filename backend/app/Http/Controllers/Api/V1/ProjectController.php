<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\ProjectResource;
use App\Support\Api\PublicContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends ApiController
{
    private const WITH = ['services', 'technologies', 'categories', 'media', 'seo'];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'service' => ['sometimes', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'featured' => ['sometimes', 'boolean'],
        ]);

        $query = PublicContent::projects()->with(self::WITH)->ordered();

        if (isset($filters['service'])) {
            $query->whereHas('services', fn ($q) => $q->where('slug', $filters['service'])->where('status', 'published'));
        }
        if (! empty($filters['featured'])) {
            $query->featured();
        }

        return $this->paginated($request, $query, ProjectResource::class);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $project = PublicContent::projects()->with(self::WITH)->where('slug', $slug)->firstOrFail();

        return $this->item((new ProjectResource($project))->resolve($request));
    }
}
