<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\Faq;
use App\Models\User;

class FaqSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'FAQs';
    }

    public function authorize(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function search(User $user, string $term): array
    {
        return Faq::query()
            ->where(fn ($q) => $q->where('question', 'like', "%{$term}%")->orWhere('answer', 'like', "%{$term}%"))
            ->limit(self::LIMIT)
            ->get(['id', 'question'])
            ->map(fn (Faq $f) => [
                'title' => $f->question,
                'subtitle' => null,
                'url' => '/portal/admin/website/faqs',
            ])
            ->all();
    }
}
