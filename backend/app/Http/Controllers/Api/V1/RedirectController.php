<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Redirect;
use Illuminate\Http\JsonResponse;

/** Active redirect rules, for the frontend or the reverse proxy to apply. Internal paths only. */
class RedirectController extends ApiController
{
    public function __invoke(): JsonResponse
    {
        return $this->item(
            Redirect::query()->where('is_active', true)->orderBy('from_path')->get()
                ->map(static fn (Redirect $r) => ['from' => $r->from_path, 'to' => $r->to_path, 'status' => $r->status_code])
                ->all(),
        );
    }
}
