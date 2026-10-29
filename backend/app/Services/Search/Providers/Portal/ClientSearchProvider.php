<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\Client;
use App\Models\User;

class ClientSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Clients';
    }

    public function authorize(User $user): bool
    {
        return ! $user->isClient() && $user->can('view-clients');
    }

    public function search(User $user, string $term): array
    {
        return Client::query()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'email'])
            ->map(fn (Client $c) => [
                'title' => $c->name,
                'subtitle' => $c->email,
                'url' => "/portal/admin/clients/{$c->id}",
            ])
            ->all();
    }
}
