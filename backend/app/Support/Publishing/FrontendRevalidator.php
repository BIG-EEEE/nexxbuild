<?php

namespace App\Support\Publishing;

use App\Models\PublishEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Collects the frontend cache tags touched during a request and sends ONE signed revalidation call
 * after the work is saved.
 *
 * Contract with the frontend (frontend/src/app/api/revalidate/route.ts):
 *   POST {FRONTEND_REVALIDATE_URL}
 *   header  x-nexxbuild-signature = hex HMAC-SHA256(raw body, secret)
 *   body    {"tags": ["services", ...], "timestamp": <unix seconds>}
 * Allowed tags are only services, projects, sitemap and site. The frontend rejects a timestamp older than
 * five minutes, which limits replay; revalidating twice is harmless.
 *
 * Failure never undoes or blocks a save: the content is already stored. Each attempt is written to
 * publish_events so an administrator can see that the live site has NOT been told, and the
 * frontend's own 10-minute fallback revalidation still refreshes it.
 */
final class FrontendRevalidator
{
    public const TAGS = ['services', 'projects', 'sitemap', 'site'];

    /** @var array<string, array{action: string, type: ?string, slug: ?string}> */
    private static array $pending = [];

    private static bool $registered = false;

    /**
     * @param  list<string>  $tags
     */
    public static function queue(array $tags, string $action, ?string $type = null, ?string $slug = null): void
    {
        if (! self::configured()) {
            return;
        }

        foreach (array_intersect($tags, self::TAGS) as $tag) {
            self::$pending[$tag] = ['action' => $action, 'type' => $type, 'slug' => $slug];
        }

        // Send after the response has been built, and only once the surrounding transaction committed.
        if (! self::$registered) {
            self::$registered = true;
            app()->terminating(static fn () => DB::afterCommit(static fn () => self::flush()));
        }
    }

    public static function configured(): bool
    {
        return filled(config('frontend.revalidate_url')) && filled(config('frontend.revalidate_secret'));
    }

    /** Sends the collected tags now. Public so jobs, commands and tests can flush explicitly. */
    public static function flush(): ?PublishEvent
    {
        self::$registered = false;
        $pending = self::$pending;
        self::$pending = [];

        if ($pending === [] || ! self::configured()) {
            return null;
        }

        $tags = array_values(array_keys($pending));
        $first = reset($pending);
        $body = json_encode(['tags' => $tags, 'timestamp' => time()], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $body, (string) config('frontend.revalidate_secret'));

        $event = new PublishEvent([
            'tags' => $tags,
            'subject_type' => $first['type'],
            'subject_slug' => $first['slug'],
            'action' => $first['action'],
            'status' => 'failed',
            'attempts' => 0,
        ]);

        try {
            $response = Http::timeout((int) config('frontend.revalidate_timeout', 5))
                ->retry(3, 300, throw: false)
                ->withHeaders(['x-nexxbuild-signature' => $signature, 'Content-Type' => 'application/json'])
                ->withBody($body, 'application/json')
                ->post((string) config('frontend.revalidate_url'));

            $event->attempts = 1;
            $event->http_status = $response->status();
            $event->status = $response->successful() ? 'sent' : 'failed';
            if (! $response->successful()) {
                $event->error = 'Frontend answered HTTP '.$response->status().'.';
            }
        } catch (Throwable $e) {
            // Class name only: the message of a transport error can contain the URL.
            $event->error = 'Request failed ('.class_basename($e).').';
        }

        $event->save();

        return $event;
    }

    /** For tests. */
    public static function reset(): void
    {
        self::$pending = [];
        self::$registered = false;
    }
}
