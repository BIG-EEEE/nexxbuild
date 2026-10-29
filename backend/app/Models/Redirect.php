<?php

namespace App\Models;

use App\Models\Concerns\FlushesContentCache;
use App\Models\Concerns\NotifiesFrontend;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * A permanent redirect between two internal paths. Safety rules are enforced when a rule is saved,
 * not only in a form, so no code path can store an open redirect or a loop:
 *  - both paths are root-relative ("/x"), never "//host", a scheme, a backslash or a control character;
 *  - from and to differ, and following the rules from `to` never returns to `from`.
 */
#[Fillable(['from_path', 'to_path', 'status_code', 'is_active'])]
class Redirect extends Model
{
    use FlushesContentCache, NotifiesFrontend;

    private const MAX_HOPS = 10;

    /** @return list<string> */
    public function frontendTags(): array
    {
        return ['sitemap'];
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'status_code' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(static function (Redirect $r): void {
            $r->from_path = self::normalise((string) $r->from_path);
            $r->to_path = self::normalise((string) $r->to_path);

            if (! in_array((int) $r->status_code ?: 301, [301, 302, 307, 308], true)) {
                throw new InvalidArgumentException('Redirect status must be 301, 302, 307 or 308.');
            }
            if ($r->from_path === $r->to_path) {
                throw new InvalidArgumentException('A redirect cannot point to itself.');
            }
            if (self::leadsBackTo($r->to_path, $r->from_path, $r->id)) {
                throw new InvalidArgumentException('This redirect would create a loop.');
            }
        });
    }

    /** Accepts only a plain internal path; returns it without a trailing slash. */
    public static function normalise(string $path): string
    {
        $path = trim($path);

        if (
            $path === ''
            || $path[0] !== '/'
            || str_starts_with($path, '//')
            || str_contains($path, '\\')
            || preg_match('/[\x00-\x1F\x7F\s]/', $path)
            || preg_match('#^/+[a-z][a-z0-9+.-]*:#i', $path)
            || str_contains($path, '/../')
            || str_ends_with($path, '/..')
        ) {
            throw new InvalidArgumentException('Redirect paths must be internal paths such as /services/example.');
        }

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    private static function leadsBackTo(string $start, string $target, ?int $ignoreId): bool
    {
        $seen = [];
        $current = $start;

        for ($i = 0; $i < self::MAX_HOPS; $i++) {
            if ($current === $target) {
                return true;
            }
            if (isset($seen[$current])) {
                return true;
            }
            $seen[$current] = true;

            $next = self::query()
                ->where('from_path', $current)
                ->where('is_active', true)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->value('to_path');

            if ($next === null) {
                return false;
            }
            $current = $next;
        }

        return true; // chain too long: treat as unsafe
    }
}
