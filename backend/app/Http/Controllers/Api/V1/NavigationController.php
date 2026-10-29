<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\NavigationItem;
use Illuminate\Http\JsonResponse;

/** Active links only, grouped (primary header links, footer links). */
class NavigationController extends ApiController
{
    public function __invoke(): JsonResponse
    {
        $groups = NavigationItem::query()->active()->ordered()->get()
            ->groupBy('group')
            ->map(static fn ($items) => $items->map(static fn (NavigationItem $i) => [
                'label' => $i->label,
                'href' => $i->href,
                'external' => (bool) $i->is_external,
                'newTab' => (bool) $i->open_in_new_tab,
            ])->values()->all())
            ->all();

        return $this->item($groups);
    }
}
