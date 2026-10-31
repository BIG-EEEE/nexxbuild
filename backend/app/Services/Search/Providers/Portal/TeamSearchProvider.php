<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\User;

class TeamSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Team';
    }

    public function authorize(User $user): bool
    {
        return $user->can('manage-users');
    }

    public function search(User $user, string $term): array
    {
        return User::query()
            ->whereNull('client_id')
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'email'])
            ->map(fn (User $u) => [
                'title' => $u->name,
                'subtitle' => $u->email,
                'url' => "/portal/admin/team/{$u->id}",
            ])
            ->all();
    }
}
