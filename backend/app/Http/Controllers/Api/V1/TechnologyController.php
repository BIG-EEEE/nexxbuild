<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Technology;
use App\Support\Api\PublicMedia;
use Illuminate\Http\JsonResponse;

class TechnologyController extends ApiController
{
    public function __invoke(): JsonResponse
    {
        $items = Technology::query()
            ->where('is_active', true)
            ->orderBy('order')
            ->orderBy('name')
            ->get()
            ->map(static fn (Technology $t) => array_filter([
                'id' => $t->slug,
                'name' => $t->name,
                'logo' => PublicMedia::localPath($t->logo_path),
            ]))
            ->values()
            ->all();

        return $this->item($items);
    }
}
