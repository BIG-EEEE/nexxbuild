<?php

namespace App\Services\Search;

use App\Models\User;

/**
 * One search surface for both staff and clients — every category is
 * scoped by whatever permission/ownership already gates that data's own
 * page (M12.1), never a separate access model. A Developer with no
 * project assignments simply gets empty project/file/message results,
 * the same "assigned-only" boundary MyWorkController already enforces.
 *
 * This service has no per-type knowledge of its own (M18 follow-up "search
 * registry") — it only ever iterates PortalSearchProviderRegistry, so
 * adding a new searchable resource type never means editing this class.
 */
class PortalSearchService
{
    public function __construct(private readonly PortalSearchProviderRegistry $registry) {}

    /**
     * @return array<int, array{category: string, items: array<int, array{title: string, subtitle: ?string, url: string}>}>
     */
    public function search(User $user, string $term): array
    {
        $term = trim($term);

        if ($term === '') {
            return [];
        }

        $groups = [];

        foreach ($this->registry->all() as $provider) {
            if (! $provider->authorize($user)) {
                continue;
            }

            $items = $provider->search($user, $term);

            if ($items !== []) {
                $groups[] = ['category' => $provider->category(), 'items' => $items];
            }
        }

        return $groups;
    }
}
