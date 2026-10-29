<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\Testimonial;
use App\Models\User;

/**
 * No dedicated edit page exists for a single testimonial — they're managed
 * inline on the list page, same as the admin UI itself, so every result
 * links back to that list rather than a URL that doesn't exist.
 */
class TestimonialSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Testimonials';
    }

    public function authorize(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function search(User $user, string $term): array
    {
        return Testimonial::query()
            ->where(fn ($q) => $q->where('author', 'like', "%{$term}%")
                ->orWhere('company', 'like', "%{$term}%")
                ->orWhere('quote', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'author', 'company'])
            ->map(fn (Testimonial $t) => [
                'title' => $t->author,
                'subtitle' => $t->company,
                'url' => '/portal/admin/website/testimonials',
            ])
            ->all();
    }
}
