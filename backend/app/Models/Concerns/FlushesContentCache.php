<?php

namespace App\Models\Concerns;

use App\Support\Cache\ContentCache;

/** Any change to public content invalidates the content cache, so editors never have to clear caches by hand. */
trait FlushesContentCache
{
    protected static function bootFlushesContentCache(): void
    {
        $flush = static fn () => ContentCache::flush();

        static::saved($flush);
        static::deleted($flush);

        if (method_exists(static::class, 'restored')) {
            static::restored($flush);
        }
    }
}
