<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;

/** Published testimonials only. No rating is returned: stars are never shown without a source. */
class TestimonialController extends ApiController
{
    public function __invoke(): JsonResponse
    {
        $items = Testimonial::query()->published()->orderByDesc('is_featured')->orderBy('id')->get()
            ->map(static fn (Testimonial $t) => array_filter([
                'author' => $t->author,
                'role' => $t->role,
                'company' => $t->company,
                'quote' => $t->quote,
            ]))
            ->values()
            ->all();

        return $this->item($items);
    }
}
