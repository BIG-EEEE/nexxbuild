<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\Project;
use App\Models\User;

/**
 * Every role can see *some* projects, so authorize() is always true — the
 * row-level boundary (client's own projects, or a non-manage-all-projects
 * staffer's assigned projects) lives entirely inside search().
 */
class ProjectSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Projects';
    }

    public function authorize(User $user): bool
    {
        return true;
    }

    public function search(User $user, string $term): array
    {
        if ($user->isClient()) {
            return Project::query()
                ->where('client_id', $user->client_id)
                ->where('name', 'like', "%{$term}%")
                ->limit(self::LIMIT)
                ->get(['id', 'slug', 'name'])
                ->map(fn (Project $p) => [
                    'title' => $p->name,
                    'subtitle' => null,
                    'url' => "/portal/projects/{$p->slug}",
                ])
                ->all();
        }

        $scopedProjectIds = $user->can('manage-all-projects')
            ? null
            : $user->assignedProjects()->pluck('projects.id');

        return Project::query()
            ->when($scopedProjectIds !== null, fn ($q) => $q->whereIn('id', $scopedProjectIds))
            ->where('name', 'like', "%{$term}%")
            ->limit(self::LIMIT)
            ->get(['id', 'slug', 'name'])
            ->map(fn (Project $p) => [
                'title' => $p->name,
                'subtitle' => null,
                'url' => "/portal/admin/projects/{$p->slug}",
            ])
            ->all();
    }
}
