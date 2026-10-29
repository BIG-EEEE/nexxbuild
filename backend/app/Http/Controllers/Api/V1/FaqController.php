<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Faq;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FaqController extends ApiController
{
    public function __invoke(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'service' => ['sometimes', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
        ]);

        $query = Faq::query()->published()->ordered();

        if (isset($filters['service'])) {
            $service = Service::query()->published()->where('slug', $filters['service'])->first();
            // An unknown or unpublished service has no public FAQs: same answer, no hint why.
            $service
                ? $query->where('faqable_type', $service->getMorphClass())->where('faqable_id', $service->id)
                : $query->whereRaw('1 = 0');
        } else {
            $query->global();
        }

        return $this->item($query->get()->map(static fn (Faq $f) => [
            'question' => $f->question,
            'answer' => $f->answer,
        ])->all());
    }
}
