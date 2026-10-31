<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Response;

/**
 * A route rather than the static public/robots.txt it replaces — needed to
 * reference this install's own absolute sitemap URL, and to explicitly
 * disallow the auth-walled /portal and one-time-setup /install prefixes.
 * Neither actually exposes data (both are gated well before any content
 * would render), but leaving them crawlable wastes crawl budget and lets
 * a login-shell URL get indexed. /status stays crawlable — it's a
 * genuinely public page, not an admin surface.
 *
 * AI crawlers are named explicitly so the policy is deliberate rather than
 * implied: answer engines (which fetch pages to quote and cite them) and
 * model-training crawlers may read the public site (training crawlers can
 * be switched off under Admin > SEO & AI search). A site-wide
 * `noindex` default in Settings closes it to everyone.
 */
class RobotsController extends Controller
{
    /** Retrieval / answer crawlers: they fetch pages to quote in answers, with attribution. */
    private const AI_ANSWER_BOTS = ['OAI-SearchBot', 'ChatGPT-User', 'PerplexityBot', 'Perplexity-User', 'Claude-SearchBot', 'Claude-User', 'Applebot'];

    /** Training crawlers: they collect content to train models. */
    private const AI_TRAINING_BOTS = ['GPTBot', 'ClaudeBot', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Bytespider', 'meta-externalagent'];

    private const PRIVATE_PATHS = ['/portal', '/install', '/login', '/cart', '/checkout', '/search'];

    public function __invoke(): Response
    {
        $disallow = array_map(fn (string $path) => 'Disallow: '.$path, self::PRIVATE_PATHS);

        $settings = SiteSetting::current();

        if (str_contains((string) $settings->seo_robots_default, 'noindex')) {
            $lines = ['User-agent: *', 'Disallow: /', ''];
        } else {
            $lines = ['User-agent: *', ...$disallow, ''];

            $lines[] = '# AI assistants and answer engines: these may read and cite the public pages.';
            foreach (self::AI_ANSWER_BOTS as $bot) {
                $lines = [...$lines, "User-agent: {$bot}", 'Allow: /', ...$disallow, ''];
            }

            // Switchable under Admin > SEO & AI search; answer engines above stay allowed either way.
            $allowTraining = $settings->seo_ai_training ?? true;
            $lines[] = '# Model-training crawlers: '.($allowTraining ? 'allowed, so AI models describe the studio accurately.' : 'not allowed (Admin > SEO & AI search).');
            foreach (self::AI_TRAINING_BOTS as $bot) {
                $lines = [...$lines, "User-agent: {$bot}", ...($allowTraining ? ['Allow: /', ...$disallow] : ['Disallow: /']), ''];
            }
        }

        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
