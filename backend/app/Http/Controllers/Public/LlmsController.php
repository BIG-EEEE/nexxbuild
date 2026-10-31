<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Support\Blog\BlockTextExtractor;
use App\Support\Cache\ContentCache;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * llms.txt and llms-full.txt: a plain-markdown map of the site for AI
 * assistants and answer engines (see llmstxt.org). Built from published
 * content only, with the same visibility rules the sitemap uses, so a draft
 * service, private project or scheduled post never appears.
 */
class LlmsController extends Controller
{
    public function index(): Response
    {
        // Cached until any public content changes (FlushesContentCache).
        return $this->text(ContentCache::remember('llms:'.url('/'), fn () => implode("\n", $this->lines())));
    }

    /** The same map, followed by the readable text of the latest blog posts. */
    public function full(BlockTextExtractor $extractor): Response
    {
        return $this->text(ContentCache::remember('llms-full:'.url('/'), fn () => $this->fullText($extractor)));
    }

    private function fullText(BlockTextExtractor $extractor): string
    {
        $out = [...$this->lines(), '---', ''];

        foreach (Post::published()->latest('published_at')->limit(30)->get() as $post) {
            $text = trim($extractor->toPlainText(is_array($post->content) ? $post->content : []));
            $out = [...$out, '# '.$post->title, 'Source: '.url("/blog/{$post->slug}"), ''];
            if ($text !== '') {
                $out = [...$out, $text, ''];
            }
        }

        return implode("\n", $out);
    }

    /** @return list<string> */
    private function lines(): array
    {
        $settings = SiteSetting::current();
        $brand = $settings->brand_name ?: config('app.name');
        $out = ["# {$brand}", ''];

        if ($about = $this->clean($settings->seo_default_description)) {
            $out = [...$out, "> {$about}", ''];
        }

        $facts = array_filter([
            $settings->short_name ? "- Also known as: {$settings->short_name}" : null,
            $settings->contact_location ? "- Based in: {$settings->contact_location}" : null,
            $settings->contact_email ? "- Email: {$settings->contact_email}" : null,
            $settings->contact_phone ? "- Phone: {$settings->contact_phone}" : null,
            $settings->contact_whatsapp ? "- WhatsApp: {$settings->contact_whatsapp}" : null,
        ]);
        if ($facts !== []) {
            $out = [...$out, '## About', ...$facts, ''];
        }

        $out = [...$out, '## Key pages',
            $this->link('About', '/about', 'Who Kwesi Moore Digital is and how the studio works'),
            $this->link('Services', '/services', 'WordPress, ecommerce, custom software, UI/UX and performance & SEO'),
            $this->link('Work', '/work', 'Selected client and studio projects'),
            $this->link('Pricing', '/pricing', 'Plans and starting prices'),
            $this->link('Blog', '/blog', 'Articles and guides'),
            $this->link('Start a project', '/start-a-project', 'Project intake form: pick a project type and answer the relevant questions'),
            $this->link('Contact', '/contact'),
            ''];

        $services = Service::published()->ordered()->get(['slug', 'name', 'short_description']);
        if ($services->isNotEmpty()) {
            $out[] = '## Services';
            foreach ($services as $s) {
                $out[] = $this->link($s->name, "/services/{$s->slug}", $this->clean($s->short_description));
            }
            $out[] = '';
        }

        $projects = Project::public()->ordered()->get(['slug', 'name', 'summary']);
        if ($projects->isNotEmpty()) {
            $out[] = '## Work';
            foreach ($projects as $p) {
                $out[] = $this->link($p->name, "/work/{$p->slug}", $this->clean($p->summary));
            }
            $out[] = '';
        }

        $products = Product::query()->active()->ordered()->get(['slug', 'name', 'short_description']);
        if ($products->isNotEmpty()) {
            $out[] = '## Products';
            foreach ($products as $p) {
                $out[] = $this->link($p->name, "/shop/{$p->slug}", $this->clean($p->short_description));
            }
            $out[] = '';
        }

        $posts = Post::published()->latest('published_at')->limit(30)->get(['slug', 'title', 'excerpt']);
        if ($posts->isNotEmpty()) {
            $out[] = '## Blog';
            foreach ($posts as $p) {
                $out[] = $this->link($p->title, "/blog/{$p->slug}", $this->clean($p->excerpt));
            }
            $out[] = '';
        }

        return [...$out, '## Optional',
            $this->link('Sitemap', '/sitemap.xml'),
            $this->link('Blog feed (RSS)', '/blog/feed'),
            $this->link('Full text version', '/llms-full.txt'),
            ''];
    }

    private function link(string $label, string $path, string $note = ''): string
    {
        return '- ['.$label.']('.url($path).')'.($note !== '' ? ': '.$note : '');
    }

    private function clean(?string $text): string
    {
        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $text)) ?? ''), 300, '…');
    }

    private function text(string $body): Response
    {
        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
