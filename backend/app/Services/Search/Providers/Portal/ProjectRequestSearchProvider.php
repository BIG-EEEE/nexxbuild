<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\ProjectRequest;
use App\Models\User;

class ProjectRequestSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Requests';
    }

    public function authorize(User $user): bool
    {
        return $user->isClient();
    }

    public function search(User $user, string $term): array
    {
        return ProjectRequest::query()
            ->whereHas('project', fn ($q) => $q->where('client_id', $user->client_id))
            ->where('title', 'like', "%{$term}%")
            ->with('project:id,name')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (ProjectRequest $r) => [
                'title' => $r->title,
                'subtitle' => $r->project->name,
                'url' => "/portal/requests/{$r->id}",
            ])
            ->all();
    }
}
