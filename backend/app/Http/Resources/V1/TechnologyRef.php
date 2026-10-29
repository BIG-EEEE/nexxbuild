<?php

namespace App\Http\Resources\V1;

use App\Models\Technology;
use Illuminate\Support\Collection;

final class TechnologyRef
{
    /**
     * Active technologies of a service or project, as {id, label?}.
     *
     * @param  Collection<int, Technology>  $technologies
     * @return list<array{id: string, label?: string}>
     */
    public static function many(Collection $technologies): array
    {
        return $technologies
            ->where('is_active', true)
            // The editor's order for this service or project, then the catalogue order.
            ->sortBy([
                fn (Technology $a, Technology $b) => (int) $a->pivot?->position <=> (int) $b->pivot?->position,
                ['order', 'asc'],
                ['name', 'asc'],
            ])
            ->map(static function (Technology $t): array {
                $label = trim((string) ($t->pivot?->label ?? ''));

                return array_filter(['id' => $t->slug, 'label' => $label !== '' ? $label : null]);
            })
            ->values()
            ->all();
    }
}
