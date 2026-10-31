<?php

namespace App\Models\Concerns;

use App\Support\Publishing\FrontendRevalidator;
use Illuminate\Database\Eloquent\Model;

/**
 * Tells the public site when this model's content changes. A model lists the frontend cache tags it
 * feeds in `frontendTags()`. Sending is batched and failure-tolerant (FrontendRevalidator).
 *
 * @mixin Model
 */
trait NotifiesFrontend
{
    /** @return list<string> */
    abstract public function frontendTags(): array;

    protected static function bootNotifiesFrontend(): void
    {
        static::saved(static fn (Model $m) => FrontendRevalidator::queue(
            $m->frontendTags(), 'saved', class_basename($m), $m->slug ?? null,
        ));
        static::deleted(static fn (Model $m) => FrontendRevalidator::queue(
            $m->frontendTags(), 'deleted', class_basename($m), $m->slug ?? null,
        ));
    }
}
