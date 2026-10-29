<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\Form;
use App\Models\User;

class FormSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Forms';
    }

    public function authorize(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function search(User $user, string $term): array
    {
        return Form::query()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('slug', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'status'])
            ->map(fn (Form $f) => [
                'title' => $f->name,
                'subtitle' => ucfirst($f->status),
                'url' => "/portal/admin/forms/{$f->id}/edit",
            ])
            ->all();
    }
}
