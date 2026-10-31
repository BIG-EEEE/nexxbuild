<?php

namespace App\Support\Publishing;

use App\Models\Project;
use App\Models\Service;

/**
 * Checks run before and after publishing.
 *
 * "blocker" = the website's content contract (frontend/src/lib/content/schema.ts) would reject the
 * record, so the public API would silently drop it. Saving a record as published or public with a
 * blocker is refused, with a message beside the field.
 *
 * "warning" = a recommendation (search snippet length, missing social image text). Never blocks.
 *
 * @phpstan-type Check array{level: 'blocker'|'warning', field: string, message: string}
 */
final class PublishChecks
{
    public const TITLE_MAX = 70;

    public const DESCRIPTION_MIN = 50;

    public const DESCRIPTION_MAX = 170;

    /**
     * Blockers for a service about to be saved as published. `$input` is the validated request data.
     *
     * @param  array<string, mixed>  $input
     * @return list<Check>
     */
    public static function serviceBlockers(array $input): array
    {
        $checks = [];

        $deliverables = array_filter((array) ($input['deliverables'] ?? []), static fn ($d) => filled($d['title'] ?? null) && filled($d['description'] ?? null));
        if ($deliverables === []) {
            $checks[] = self::blocker('deliverables', 'Add at least one deliverable with a title and a description before publishing.');
        }

        return [...$checks, ...self::seoBlockers((array) ($input['seo'] ?? []), (string) ($input['name'] ?? ''), (string) ($input['short_description'] ?? ''))];
    }

    /**
     * Blockers for a project about to be saved as public.
     *
     * @param  array<string, mixed>  $input
     * @return list<Check>
     */
    public static function projectBlockers(array $input, ?Project $existing = null): array
    {
        $checks = [];

        if (blank($input['summary'] ?? null)) {
            $checks[] = self::blocker('summary', 'A public project needs a one-sentence summary.');
        }

        $permissionRecorded = (bool) ($input['permission_recorded'] ?? $existing?->permission_recorded_at);
        if (! $permissionRecorded) {
            $checks[] = self::blocker('permission_recorded', 'Record the publication permission (who approved showing this project) before making it public.');
        } elseif (blank($input['permission_note'] ?? $existing?->permission_note)) {
            $checks[] = self::blocker('permission_note', 'Say who gave permission and where it is recorded.');
        }

        return [...$checks, ...self::seoBlockers((array) ($input['seo'] ?? []), (string) ($input['name'] ?? ''), (string) ($input['summary'] ?? ''))];
    }

    /**
     * Recommendations and live status for an existing record, shown in the editor.
     *
     * @return list<Check>
     */
    public static function forService(Service $service): array
    {
        $service->loadMissing('seo');

        return [
            ...self::serviceBlockers([
                'name' => $service->name,
                'short_description' => $service->short_description,
                'deliverables' => $service->deliverables,
                'seo' => $service->seo?->only(['title', 'description']) ?? [],
            ]),
            ...self::seoWarnings($service),
        ];
    }

    /**
     * @return list<Check>
     */
    public static function forProject(Project $project): array
    {
        $project->loadMissing('seo', 'media');

        $checks = self::projectBlockers([
            'name' => $project->name,
            'summary' => $project->summary,
            'permission_note' => $project->permission_note,
            'seo' => $project->seo?->only(['title', 'description']) ?? [],
        ], $project);

        if ($project->featured_image && (blank($project->cover_alt) || ! $project->cover_width || ! $project->cover_height)) {
            $checks[] = self::warning('featured_image', 'The cover image needs alt text and its size, otherwise the website leaves it out.');
        }
        foreach ($project->media->where('type', 'screenshot') as $shot) {
            if (blank($shot->alt_text) || ! $shot->width || ! $shot->height) {
                $checks[] = self::warning('media', "A screenshot ({$shot->path}) has no alt text or size, so the website leaves it out.");
            }
        }

        return [...$checks, ...self::seoWarnings($project)];
    }

    /**
     * @param  array<string, mixed>  $seo
     * @return list<Check>
     */
    private static function seoBlockers(array $seo, string $fallbackTitle, string $fallbackDescription): array
    {
        $checks = [];
        $title = trim((string) (($seo['title'] ?? '') ?: $fallbackTitle));
        $description = trim((string) (($seo['description'] ?? '') ?: $fallbackDescription));

        if ($title === '' || mb_strlen($title) > self::TITLE_MAX) {
            $checks[] = self::blocker('seo.title', 'The search title must be 1 to '.self::TITLE_MAX.' characters.');
        }
        if (mb_strlen($description) < self::DESCRIPTION_MIN || mb_strlen($description) > self::DESCRIPTION_MAX) {
            $checks[] = self::blocker(
                'seo.description',
                'The search description must be '.self::DESCRIPTION_MIN.' to '.self::DESCRIPTION_MAX.' characters (now '.mb_strlen($description).'). Write one in the SEO section.',
            );
        }

        return $checks;
    }

    /** @return list<Check> */
    private static function seoWarnings(Service|Project $model): array
    {
        $seo = $model->seo;
        $checks = [];

        if (blank($seo?->title)) {
            $checks[] = self::warning('seo.title', 'No search title set: the name is used.');
        }
        if (blank($seo?->description)) {
            $checks[] = self::warning('seo.description', 'No search description set: the short summary is used.');
        }
        if ($seo?->og_image && blank($seo->og_image_alt)) {
            $checks[] = self::warning('seo.og_image_alt', 'The social image has no alt text, so the website leaves it out.');
        }
        if ($seo && str_contains((string) $seo->robots, 'noindex')) {
            $checks[] = self::warning('seo.robots', 'This page is set to noindex: it is hidden from search engines and left out of the sitemap.');
        }

        return $checks;
    }

    /** @return Check */
    private static function blocker(string $field, string $message): array
    {
        return ['level' => 'blocker', 'field' => $field, 'message' => $message];
    }

    /** @return Check */
    private static function warning(string $field, string $message): array
    {
        return ['level' => 'warning', 'field' => $field, 'message' => $message];
    }
}
