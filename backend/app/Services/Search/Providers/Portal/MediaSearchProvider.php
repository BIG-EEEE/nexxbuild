<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\Media;
use App\Models\User;

class MediaSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Media';
    }

    public function authorize(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function search(User $user, string $term): array
    {
        // Reuses the model's own scopeSearch() rather than duplicating its
        // matched columns — the media library index page and this provider
        // must never drift out of sync on what counts as a match.
        return Media::query()
            ->search($term)
            ->limit(self::LIMIT)
            ->get(['id', 'original_filename', 'title'])
            ->map(fn (Media $m) => [
                'title' => $m->title ?: $m->original_filename,
                'subtitle' => $m->title ? $m->original_filename : null,
                'url' => '/portal/admin/media',
            ])
            ->all();
    }
}
