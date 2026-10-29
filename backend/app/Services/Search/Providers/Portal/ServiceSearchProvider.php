<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\Service;
use App\Models\User;

class ServiceSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Services';
    }

    public function authorize(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function search(User $user, string $term): array
    {
        return Service::query()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('tagline', 'like', "%{$term}%")
                ->orWhere('slug', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'tagline'])
            ->map(fn (Service $s) => [
                'title' => $s->name,
                'subtitle' => $s->tagline,
                'url' => "/portal/admin/website/services/{$s->id}/edit",
            ])
            ->all();
    }
}
