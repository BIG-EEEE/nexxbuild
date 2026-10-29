<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\V1\ServiceResource;
use App\Support\Api\PublicContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends ApiController
{
    private const WITH = ['technologies', 'faqs', 'seo'];

    public function index(Request $request): JsonResponse
    {
        ServiceResource::resetCache();

        return $this->paginated(
            $request,
            PublicContent::services()->with(self::WITH)->ordered(),
            ServiceResource::class,
        );
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        ServiceResource::resetCache();
        $service = PublicContent::services()->with(self::WITH)->where('slug', $slug)->firstOrFail();

        return $this->item((new ServiceResource($service))->resolve($request));
    }
}
