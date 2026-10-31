<?php

namespace App\Models\Concerns;

use App\Models\Redirect;
use Illuminate\Database\Eloquent\Model;

/**
 * Changing the slug of a record that has been public would break every inbound link and its search
 * ranking. After the change is saved, a permanent redirect from the old public path to the new one
 * is stored (Redirect validates it: internal paths only, no loops). Any older redirect that pointed
 * at the old path is repointed so chains stay one hop long.
 *
 * @mixin Model
 */
trait RedirectsOnSlugChange
{
    /** Public URL prefix of the model, e.g. "/services". */
    abstract public function publicPathPrefix(): string;

    protected static function bootRedirectsOnSlugChange(): void
    {
        static::updated(static function (Model $m): void {
            if (! $m->wasChanged('slug')) {
                return;
            }

            $prefix = $m->publicPathPrefix();
            $old = $prefix.'/'.$m->getOriginal('slug');
            $new = $prefix.'/'.$m->slug;

            // A rule that sends visitors from the NEW path somewhere would now shadow the record.
            Redirect::query()->where('from_path', $new)->delete();

            // Keep chains one hop long: anything that pointed at the old path now points at the new one.
            Redirect::query()->where('to_path', $old)->get()->each(
                static fn (Redirect $r) => $r->update(['to_path' => $new]),
            );

            Redirect::query()->updateOrCreate(
                ['from_path' => $old],
                ['to_path' => $new, 'status_code' => 301, 'is_active' => true],
            );
        });
    }
}
