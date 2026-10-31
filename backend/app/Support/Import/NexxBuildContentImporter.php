<?php

namespace App\Support\Import;

use App\Models\Faq;
use App\Models\NavigationItem;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\Technology;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Loads the verified NexxBuild content (exported from the frontend by
 * frontend/scripts/export-content.mjs) into the CMS. Re-runnable: every record is keyed by slug.
 *
 * Publication gate: services are imported as published. Projects are imported HELD BACK
 * (is_public = false, no permission recorded), because written permission to show each client
 * project, its screenshots and the credit for KMD-built work (decisions D-09, D-10, D-22) is not on
 * record. Pass $approveProjectsNote to record the owner's approval and publish them in the same run.
 */
final class NexxBuildContentImporter
{
    /** @var list<string> */
    private array $warnings = [];

    /** @var array<string, int> */
    private array $counts = [];

    /** @param  array<string, mixed>  $data */
    public function __construct(private readonly array $data, private readonly ?string $frontendPublic = null) {}

    public static function fromFile(string $path, ?string $frontendPublic = null): self
    {
        if (! is_file($path)) {
            throw new InvalidArgumentException("Content file not found: {$path}");
        }
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        return new self($data, $frontendPublic);
    }

    /**
     * @return array{counts: array<string, int>, warnings: list<string>}
     */
    public function import(?string $approveProjectsNote = null): array
    {
        DB::transaction(function () use ($approveProjectsNote): void {
            $this->site();
            $this->technologies();
            $techIds = Technology::query()->pluck('id', 'slug')->all();
            $this->services($techIds);
            $this->projects($techIds, $approveProjectsNote);
            $this->navigation();
        });

        return ['counts' => $this->counts, 'warnings' => $this->warnings];
    }

    private function bump(string $key): void
    {
        $this->counts[$key] = ($this->counts[$key] ?? 0) + 1;
    }

    private function site(): void
    {
        $site = $this->data['site'] ?? [];
        $contact = $site['contact'] ?? [];
        $phones = $contact['phones'] ?? [];
        $emails = $contact['emails'] ?? [];

        $settings = SiteSetting::current();

        // Clear anything a copy of the old KMD defaults left behind: no location or WhatsApp number
        // has been supplied for NexxBuild.
        $settings->update(['contact_location' => null, 'contact_whatsapp' => null]);

        $settings->update(array_filter([
            'brand_name' => $site['name'] ?? null,
            'short_name' => $site['name'] ?? null,
            'tagline' => $site['tagline'] ?? null,
            'company_description' => $site['description'] ?? null,
            'contact_email' => $contact['email'] ?? ($emails[0] ?? null),
            'sales_email' => collect($emails)->first(fn ($e) => str_starts_with($e, 'sales@')),
            'contact_phone' => $phones[0]['display'] ?? null,
            'secondary_phone' => $phones[1]['display'] ?? null,
            'seo_default_description' => $site['description'] ?? null,
            'footer_text' => $site['description'] ?? null,
            'default_theme' => 'dark',
        ], static fn ($v) => $v !== null));
        $this->bump('site settings');

        // The fixtures hold no postal address, opening hours or social profile. None is invented.
        if (($site['social'] ?? []) === []) {
            $this->warnings[] = 'No social profiles were supplied, so none were created.';
        }
    }

    private function technologies(): void
    {
        foreach ($this->data['technologies'] ?? [] as $i => $t) {
            Technology::query()->updateOrCreate(['slug' => $t['id']], [
                'name' => $t['name'],
                'logo_path' => MediaImporter::resolve($t['logo'] ?? null),
                'order' => $i,
                'is_active' => true,
            ]);
            $this->bump('technologies');
            $this->checkImage($t['logo'] ?? null, "technology {$t['id']} logo");
        }
    }

    /** @param  array<string, int>  $techIds */
    private function services(array $techIds): void
    {
        foreach ($this->data['services'] ?? [] as $s) {
            $deliverables = $s['deliverables'] ?? [];

            $service = Service::query()->updateOrCreate(['slug' => $s['slug']], [
                'name' => $s['name'],
                'tier' => $s['tier'],
                'tagline' => $s['headline'],
                'short_description' => $s['summary'],
                'description' => implode("\n\n", $s['intro']),
                'hero_heading' => $s['headline'],
                'hero_intro' => $s['intro'],
                'problems' => $s['problems'] ?? [],
                'deliverables' => $deliverables,
                // KMD's own admin form edits "outcomes" as the list of what is included.
                'outcomes' => array_column($deliverables, 'title'),
                'process_steps' => $s['process'] ?? null,
                'related_services' => $s['relatedServices'] ?? [],
                'cta_label' => $s['cta']['label'] ?? null,
                'cta_href' => $s['cta']['href'] ?? null,
                'icon' => MediaImporter::resolve($s['icon'] ?? null),
                'status' => $s['status'] === 'published' ? 'published' : 'draft',
                'order' => $s['order'],
            ]);

            $service->technologies()->sync($this->techPivot($s['technologies'] ?? [], $techIds, "service {$s['slug']}"));
            $this->seo($service, $s['seo'] ?? []);
            $this->checkImage($s['icon'] ?? null, "service {$s['slug']} icon");

            foreach ($s['faqs'] ?? [] as $i => $faq) {
                Faq::query()->updateOrCreate(
                    ['faqable_type' => $service->getMorphClass(), 'faqable_id' => $service->id, 'question' => $faq['question']],
                    ['answer' => $faq['answer'], 'status' => 'published', 'order' => $i],
                );
                $this->bump('faqs');
            }
            $this->bump('services');
        }
    }

    /** @param  array<string, int>  $techIds */
    private function projects(array $techIds, ?string $approveNote): void
    {
        $serviceIds = Service::query()->pluck('id', 'slug')->all();

        foreach ($this->data['projects'] ?? [] as $p) {
            $cover = $p['cover'] ?? null;
            $approved = $approveNote !== null && $p['status'] === 'published';

            $project = Project::query()->updateOrCreate(['slug' => $p['slug']], [
                'name' => $p['name'],
                'summary' => $p['summary'],
                'category_label' => $p['category'],
                'overview' => implode("\n\n", $p['context'] ?? []) ?: null,
                'strategy' => implode("\n\n", $p['solution'] ?? []) ?: null,
                'context' => $p['context'] ?? [],
                'work' => $p['work'] ?? [],
                'solution' => $p['solution'] ?? [],
                'outcomes' => $p['outcomes'] ?? [],
                'featured_image' => MediaImporter::resolve($cover['url'] ?? null),
                'cover_alt' => $cover['alt'] ?? null,
                'cover_width' => $cover['width'] ?? null,
                'cover_height' => $cover['height'] ?? null,
                'external_url' => $p['externalUrl'] ?? null,
                'order' => $p['order'],
                'status' => 'completed',
                // Held back until permission is recorded (see the class comment).
                'is_public' => $approved,
                'published_at' => $approved ? now() : null,
                'permission_recorded_at' => $approved ? now() : null,
                'permission_note' => $approved ? $approveNote : null,
            ]);

            $project->services()->sync(collect($p['services'] ?? [])->map(function (string $slug) use ($serviceIds, $p) {
                if (! isset($serviceIds[$slug])) {
                    $this->warnings[] = "Project {$p['slug']} lists unknown service {$slug}; skipped.";

                    return null;
                }

                return $serviceIds[$slug];
            })->filter()->values()->all());

            $project->technologies()->sync($this->techPivot($p['technologies'] ?? [], $techIds, "project {$p['slug']}"));
            $this->seo($project, $p['seo'] ?? []);
            $this->checkImage($cover['url'] ?? null, "project {$p['slug']} cover");

            ProjectMedia::query()->where('project_id', $project->id)->where('type', 'screenshot')->delete();
            foreach ($p['screenshots'] ?? [] as $i => $shot) {
                $m = $shot['media'];
                ProjectMedia::query()->create([
                    'project_id' => $project->id,
                    'path' => MediaImporter::resolve($m['url']),
                    'type' => 'screenshot',
                    'alt_text' => $m['alt'],
                    'caption' => $shot['caption'] ?? null,
                    'order' => $i,
                    'width' => $m['width'],
                    'height' => $m['height'],
                ]);
                $this->checkImage($m['url'], "project {$p['slug']} screenshot");
            }

            if (! $approved) {
                $this->warnings[] = "Project {$p['slug']} imported as held back: no publication permission is recorded.";
                $this->bump('projects awaiting approval');
            }
            $this->bump('projects');
        }
    }

    private function navigation(): void
    {
        foreach ($this->data['navigation'] ?? [] as $i => $item) {
            // /about is linked on the homepage before its page exists. The API must not advertise a
            // link to a page that returns 404, so it is stored switched off.
            $builtPage = ! in_array($item['href'], ['/about'], true);

            NavigationItem::query()->updateOrCreate(
                ['group' => 'primary', 'href' => $item['href']],
                ['label' => $item['label'], 'is_active' => $builtPage, 'is_external' => false, 'open_in_new_tab' => false, 'order' => $i],
            );
            $this->bump('navigation items');
            if (! $builtPage) {
                $this->warnings[] = "Navigation link {$item['href']} imported inactive: that page is not built.";
            }
        }
    }

    /**
     * @param  array<string, string>  $seo
     */
    private function seo(Service|Project $model, array $seo): void
    {
        // Through the morphOne relation, so the owner type and id are set by the framework.
        $model->seo()->updateOrCreate([], [
            'title' => $seo['title'] ?? null,
            'description' => $seo['description'] ?? null,
        ]);
    }

    /**
     * @param  list<array{id: string, label?: string}>  $refs
     * @param  array<string, int>  $techIds
     * @return array<int, array{label: string|null, position: int}>
     */
    private function techPivot(array $refs, array $techIds, string $owner): array
    {
        $pivot = [];
        foreach ($refs as $position => $ref) {
            if (! isset($techIds[$ref['id']])) {
                $this->warnings[] = "{$owner} uses unknown technology {$ref['id']}; skipped.";

                continue;
            }
            $pivot[$techIds[$ref['id']]] = ['label' => $ref['label'] ?? null, 'position' => $position];
        }

        return $pivot;
    }

    private function checkImage(?string $path, string $what): void
    {
        if (! $path || ! $this->frontendPublic || ! str_starts_with($path, '/') || str_starts_with($path, '/storage/')) {
            return;
        }
        if (! is_file(rtrim($this->frontendPublic, '/\\').$path)) {
            $this->warnings[] = "Missing image for {$what}: {$path}";
        }
    }
}
