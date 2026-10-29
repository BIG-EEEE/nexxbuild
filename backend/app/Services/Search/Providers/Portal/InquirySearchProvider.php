<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\ContactSubmission;
use App\Models\User;

class InquirySearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Inquiries';
    }

    public function authorize(User $user): bool
    {
        return ! $user->isClient() && $user->can('view-clients');
    }

    public function search(User $user, string $term): array
    {
        return ContactSubmission::query()
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('company', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'email', 'company'])
            ->map(fn (ContactSubmission $s) => [
                'title' => $s->name,
                'subtitle' => $s->company ?? $s->email,
                'url' => '/portal/admin/inquiries',
            ])
            ->all();
    }
}
