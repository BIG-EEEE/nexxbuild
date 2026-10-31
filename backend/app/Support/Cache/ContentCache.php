<?php

namespace App\Support\Cache;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Cache for generated public content (sitemap, llms.txt, the blog feed,
 * social links). Every key carries a version number; saving or deleting any
 * public content bumps the version (see FlushesContentCache), so stale
 * entries are simply never read again. Works on every cache driver,
 * including `file` and `database` on shared hosting, which have no tags.
 */
final class ContentCache
{
    private const VERSION_KEY = 'content.version';

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    public static function remember(string $key, Closure $callback, int $seconds = 3600): mixed
    {
        return Cache::remember('content:'.self::version().':'.$key, $seconds, $callback);
    }

    /** Called automatically whenever public content changes. */
    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }

    private static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
