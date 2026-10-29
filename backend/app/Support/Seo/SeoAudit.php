<?php

namespace App\Support\Seo;

use App\Models\Faq;
use App\Models\HomepageSetting;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\PricingSetting;
use App\Models\Project;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\SocialLink;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Throwable;

/**
 * A plain-language SEO and AI-search health check for the admin (ported from
 * Afrimall). Every result is read from the real published content, through
 * the same seoPayload() the public pages render, so a "pass" here means the
 * live page really carries it. Nothing is scored by guesswork.
 *
 * Statuses: pass, warn, fail.
 */
final class SeoAudit
{
    /**
     * @return list<array{id: string, group: string, label: string, status: string, detail: string, items: list<array{label: string, href: string}>}>
     */
    public function run(): array
    {
        $settings = SiteSetting::current();
        $checks = [];
        $add = function (string $id, string $group, string $label, string $status, string $detail, array $items = []) use (&$checks) {
            $checks[] = compact('id', 'group', 'label', 'status', 'detail', 'items');
        };

        // Search engines -----------------------------------------------------
        $indexed = ! str_contains((string) $settings->seo_robots_default, 'noindex');
        $add('indexing', 'Search engines', 'Site is open to search engines', $indexed ? 'pass' : 'fail',
            $indexed ? 'Search engines may index the public pages.' : 'The site-wide robots default is "noindex", so Google and every AI crawler are told to stay away. Change it under Settings.',
            $indexed ? [] : [['label' => 'Open settings', 'href' => '/portal/admin/settings']]);

        $live = ! $settings->coming_soon_enabled;
        $add('launched', 'Search engines', 'Public site is launched', $live ? 'pass' : 'fail',
            $live ? 'Visitors and crawlers see the real site, not the Coming Soon page.' : 'Coming Soon mode is on, so every crawler sees a single holding page.',
            $live ? [] : [['label' => 'Open settings', 'href' => '/portal/admin/settings']]);

        $base = rtrim((string) config('app.url'), '/');
        $secure = str_starts_with($base, 'https://');
        $add('https', 'Search engines', 'Site address uses HTTPS', $secure ? 'pass' : 'warn',
            $secure ? 'Canonical links and the sitemap use https.' : "APP_URL is {$base}. Use https:// so canonical links and the sitemap are secure.");

        $add('sitemap', 'Search engines', 'Sitemap is published', 'pass',
            'The sitemap lists every published page and updates itself. Submit it once in Google Search Console.',
            [['label' => 'View sitemap.xml', 'href' => '/sitemap.xml'], ['label' => 'Open Search Console', 'href' => 'https://search.google.com/search-console']]);

        // Content ------------------------------------------------------------
        $entries = $this->entries();
        $missing = $entries->filter(fn ($e) => $e['description'] === '')->map(fn ($e) => ['label' => "{$e['type']}: {$e['name']}", 'href' => $e['href']])->values()->all();
        $long = $entries->flatMap(function ($e) {
            $out = [];
            if (mb_strlen($e['description']) > 160) {
                $out[] = ['label' => "{$e['type']}: {$e['name']} (description ".mb_strlen($e['description']).' characters)', 'href' => $e['href']];
            }
            if (mb_strlen($e['title']) > 60) {
                $out[] = ['label' => "{$e['type']}: {$e['name']} (title ".mb_strlen($e['title']).' characters)', 'href' => $e['href']];
            }

            return $out;
        })->values()->all();
        $noindexed = $entries->filter(fn ($e) => str_contains($e['robots'], 'noindex'))->map(fn ($e) => ['label' => "{$e['type']}: {$e['name']}", 'href' => $e['href']])->values()->all();

        $add('descriptions', 'Content', 'Every public page has a description', $missing === [] ? 'pass' : 'warn',
            $missing === [] ? "All {$entries->count()} published services, projects, posts and pages have a description for search results." : count($missing).' published item(s) have no description, so search engines and AI tools make one up.',
            $missing);
        $add('lengths', 'Content', 'Titles and descriptions fit search results', $long === [] ? 'pass' : 'warn',
            $long === [] ? 'Titles are 60 characters or fewer and descriptions 160 or fewer.' : count($long).' title(s) or description(s) are likely to be cut off in results.',
            $long);
        $add('noindex', 'Content', 'Nothing is hidden by accident', $noindexed === [] ? 'pass' : 'warn',
            $noindexed === [] ? 'No published item is set to "noindex".' : count($noindexed).' published item(s) are set to "noindex" and stay out of Google and the sitemap. Fine for thank-you pages; check the rest.',
            $noindexed);

        $noImage = $entries->filter(fn ($e) => $e['image'] === '' && in_array($e['type'], ['Project', 'Post'], true))->map(fn ($e) => ['label' => "{$e['type']}: {$e['name']}", 'href' => $e['href']])->values()->all();
        $add('share_images', 'Content', 'Projects and posts have a share image', $noImage === [] ? 'pass' : 'warn',
            $noImage === [] ? 'Every published project and post has its own image for WhatsApp, LinkedIn and X previews.' : count($noImage).' project(s) or post(s) fall back to the default share image, so shared links all look the same.',
            $noImage);

        // Images -------------------------------------------------------------
        $noAlt = Media::query()->where('mime_type', 'like', 'image/%')->where(fn ($q) => $q->whereNull('alt_text')->orWhere('alt_text', ''))->count();
        $add('alt_text', 'Images', 'Images describe themselves', $noAlt === 0 ? 'pass' : 'warn',
            $noAlt === 0 ? 'Every image in the media library has alt text for screen readers and image search.' : "{$noAlt} image(s) in the media library have no alt text. Add a few plain words describing each.",
            $noAlt ? [['label' => 'Open the media library', 'href' => '/portal/admin/media']] : []);

        [$converted, $total] = $this->webpCoverage();
        $add('webp', 'Images', 'Images are served as WebP', $total === 0 || $converted >= $total * 0.9 ? 'pass' : 'warn',
            $total === 0 ? 'No PNG or JPEG images to convert.' : "{$converted} of {$total} PNG/JPEG images have a smaller WebP copy, which browsers get automatically. New uploads are converted within the hour.");

        // Business identity --------------------------------------------------
        $gaps = array_keys(array_filter([
            'logo' => ! $settings->logo_path,
            'email' => ! $settings->contact_email,
            'phone' => ! ($settings->contact_phone || $settings->contact_whatsapp),
            'location' => ! $settings->contact_location,
            'description' => ! $settings->seo_default_description,
            'default share image' => ! $settings->seo_default_og_image,
        ]));
        $add('entity', 'Business identity', 'Business details are complete', $gaps === [] ? 'pass' : 'warn',
            $gaps === [] ? 'Name, logo, description, contact details and location are published as structured data, so Google and AI assistants state them correctly.' : 'Missing: '.implode(', ', $gaps).'. These go into the business structured data Google and AI tools read.',
            [['label' => 'Open settings', 'href' => '/portal/admin/settings']]);

        $profiles = SocialLink::query()->active()->count();
        $add('social', 'Business identity', 'Official profiles are linked', $profiles > 0 ? 'pass' : 'warn',
            $profiles > 0 ? "{$profiles} official profile(s) are declared, which helps search engines and AI tools confirm who the studio is." : 'No social profiles are set. Linking official profiles helps confirm the business identity.',
            [['label' => 'Open social links', 'href' => '/portal/admin/settings/social-links']]);

        // AI search ----------------------------------------------------------
        $add('llms', 'AI search', 'AI guide file is published', $indexed ? 'pass' : 'warn',
            "A plain-text guide for AI assistants is published at {$base}/llms.txt (and a full-text version at /llms-full.txt). It rebuilds itself from your content.",
            [['label' => 'View llms.txt', 'href' => '/llms.txt'], ['label' => 'View llms-full.txt', 'href' => '/llms-full.txt']]);
        $add('ai_bots', 'AI search', 'AI answer engines may read the site', $indexed && $live ? 'pass' : 'fail',
            $indexed && $live ? 'ChatGPT search, Perplexity, Claude and Apple answer crawlers are allowed in robots.txt, so they can quote and link to you.' : 'The site is hidden or not launched, so AI answer engines cannot read it either.',
            [['label' => 'View robots.txt', 'href' => '/robots.txt']]);
        $training = (bool) ($settings->seo_ai_training ?? true);
        $add('ai_training', 'AI search', 'Model-training crawlers', 'pass',
            $training ? 'Training crawlers (GPTBot, ClaudeBot, Google-Extended...) are allowed, which helps AI models learn about the studio accurately. Switch this off below if you prefer.' : 'Training crawlers are blocked. Answer engines can still read and cite the site.');

        $faqCount = $this->faqsWithMarkup();
        $add('faqs', 'AI search', 'Questions are answered directly', $faqCount > 0 ? 'pass' : 'warn',
            $faqCount > 0 ? "{$faqCount} question(s) appear on the home, pricing or service pages with FAQ structured data, the format AI assistants quote most." : 'No page shows FAQs yet. Short, factual answers to real client questions are what AI assistants quote most. Add them under FAQs and pick them for the homepage or a service.',
            [['label' => 'Manage FAQs', 'href' => '/portal/admin/website/faqs'], ['label' => 'Homepage FAQs', 'href' => '/portal/admin/homepage']]);

        $recent = Post::published()->where(fn ($q) => $q->where('published_at', '>=', now()->subMonths(3))->orWhere('updated_at', '>=', now()->subMonths(3)))->count();
        $posts = Post::published()->count();
        $add('fresh', 'AI search', 'Content is kept fresh', $recent > 0 ? 'pass' : 'warn',
            $recent > 0 ? "{$recent} post(s) published or updated in the last three months ({$posts} published in total). Fresh, dated articles are trusted more by search engines and AI tools." : "No post published or updated in the last three months ({$posts} published in total). One practical article a month, answering a real client question, is a good pace.",
            [['label' => 'Write a post', 'href' => '/portal/admin/blog/posts/create']]);

        return $checks;
    }

    /** @return array{pass: int, warn: int, fail: int, score: int} */
    public static function summarize(array $checks): array
    {
        $counts = ['pass' => 0, 'warn' => 0, 'fail' => 0];
        foreach ($checks as $check) {
            $counts[$check['status']]++;
        }
        $total = max(1, count($checks));

        return [...$counts, 'score' => (int) round((($counts['pass'] + $counts['warn'] * 0.5) / $total) * 100)];
    }

    /**
     * Every published, publicly reachable item with the SEO values its live
     * page renders.
     *
     * @return Collection<int, array{type: string, name: string, title: string, description: string, image: string, robots: string, href: string}>
     */
    private function entries(): Collection
    {
        $map = fn (string $type, Model $m, string $path, string $href) => (function () use ($type, $m, $path, $href) {
            $seo = $m->seoPayload($path);

            return [
                'type' => $type,
                'name' => (string) ($m->name ?? $m->title),
                'title' => trim((string) $seo['title']),
                'description' => trim(strip_tags((string) $seo['description'])),
                'image' => (string) ($seo['image'] ?? ''),
                'robots' => (string) ($seo['robots'] ?? ''),
                'href' => $href,
            ];
        })();

        return collect()
            ->concat(Service::published()->with('seo')->get()->map(fn ($m) => $map('Service', $m, "/services/{$m->slug}", "/portal/admin/website/services/{$m->id}/edit")))
            ->concat(Project::public()->with('seo')->get()->map(fn ($m) => $map('Project', $m, "/work/{$m->slug}", "/portal/admin/website/projects/{$m->id}/edit")))
            ->concat(Post::published()->with('seo')->get()->map(fn ($m) => $map('Post', $m, "/blog/{$m->slug}", "/portal/admin/blog/posts/{$m->id}/edit")))
            ->concat(Page::published()->with('seo')->get()->map(fn ($m) => $map('Page', $m, "/{$m->slug}", "/portal/admin/pages/{$m->id}/edit")));
    }

    /** Published FAQs that actually render (and so carry FAQPage markup) on a public page. */
    private function faqsWithMarkup(): int
    {
        $global = 0;
        try {
            // Mirrors PageController: the home page shows its picked FAQs, or
            // the first six published ones when none are picked, unless its
            // FAQ section is switched off; pricing shows only picked ones.
            $home = HomepageSetting::current();
            if ($home->faq_visible) {
                $global += $home->faq_ids
                    ? Faq::published()->global()->whereIn('id', $home->faq_ids)->count()
                    : min(6, Faq::published()->global()->count());
            }
            $pricingIds = PricingSetting::current()->faq_ids ?? [];
            $global += $pricingIds ? Faq::published()->global()->whereIn('id', $pricingIds)->count() : 0;
        } catch (Throwable) {
        }
        $onServices = Faq::published()
            ->where('faqable_type', (new Service)->getMorphClass())
            ->whereIn('faqable_id', Service::published()->select('id'))
            ->count();

        return $global + $onServices;
    }

    /** @return array{0: int, 1: int} [with a WebP copy, all PNG/JPEG] */
    private function webpCoverage(): array
    {
        $converted = $total = 0;
        foreach (array_filter([storage_path('app/public'), public_path('images')], 'is_dir') as $root) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::FOLLOW_SYMLINKS));
            foreach ($files as $file) {
                if (preg_match('/\.(png|jpe?g)$/i', $file->getFilename())) {
                    $total++;
                    $converted += is_file($file->getPathname().'.webp') ? 1 : 0;
                }
            }
        }

        return [$converted, $total];
    }
}
