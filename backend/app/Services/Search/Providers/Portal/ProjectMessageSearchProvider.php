<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\ProjectMessage;
use App\Models\User;

class ProjectMessageSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Messages';
    }

    public function authorize(User $user): bool
    {
        return ! $user->isClient();
    }

    public function search(User $user, string $term): array
    {
        $scopedProjectIds = $user->can('manage-all-projects')
            ? null
            : $user->assignedProjects()->pluck('projects.id');

        return ProjectMessage::query()
            ->when($scopedProjectIds !== null, fn ($q) => $q->whereIn('project_id', $scopedProjectIds))
            ->where('body', 'like', "%{$term}%")
            ->with('project:id,slug,name')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (ProjectMessage $m) => [
                'title' => str($m->body)->limit(80)->toString(),
                'subtitle' => $m->project->name,
                'url' => "/portal/admin/projects/{$m->project->slug}",
            ])
            ->all();
    }
}
