<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\ProjectFile;
use App\Models\User;

class ProjectFileSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Files';
    }

    public function authorize(User $user): bool
    {
        return true;
    }

    public function search(User $user, string $term): array
    {
        if ($user->isClient()) {
            return ProjectFile::query()
                ->whereHas('project', fn ($q) => $q->where('client_id', $user->client_id))
                ->where('client_visible', true)
                ->where('original_filename', 'like', "%{$term}%")
                ->with('project:id,name')
                ->limit(self::LIMIT)
                ->get()
                ->map(fn (ProjectFile $f) => [
                    'title' => $f->original_filename,
                    'subtitle' => $f->project->name,
                    'url' => "/portal/files/{$f->id}/download",
                ])
                ->all();
        }

        $scopedProjectIds = $user->can('manage-all-projects')
            ? null
            : $user->assignedProjects()->pluck('projects.id');

        return ProjectFile::query()
            ->when($scopedProjectIds !== null, fn ($q) => $q->whereIn('project_id', $scopedProjectIds))
            ->where('original_filename', 'like', "%{$term}%")
            ->with('project:id,name')
            ->limit(self::LIMIT)
            ->get()
            ->map(fn (ProjectFile $f) => [
                'title' => $f->original_filename,
                'subtitle' => $f->project->name,
                'url' => "/portal/files/{$f->id}/download",
            ])
            ->all();
    }
}
