<?php

namespace App\Support\Blog;

/**
 * The closed block vocabulary (M13.1 §2/§3) — a fixed list, not an
 * open-ended page builder. Adding a block type is a one-line change here
 * plus a sanitizer case, never a schema migration (the whole array lives
 * in `posts.content` as JSON).
 */
class BlockTypes
{
    public const ALL = [
        'paragraph', 'heading', 'image', 'gallery', 'video', 'quote', 'callout',
        'divider', 'list', 'table', 'button', 'embed', 'image_text', 'columns',
        'faq', 'related_services', 'related_projects', 'related_products',
        // M17 — modern design/layout blocks for the Page Builder. Reuses
        // this same closed vocabulary rather than a second block system,
        // so these are available to blog posts too.
        'hero', 'cta', 'stats', 'logo_cloud', 'card_grid', 'carousel', 'tabs', 'timeline', 'testimonials',
        'form',
    ];

    /**
     * youtube.com/vimeo.com only — an embed block is never a bare
     * arbitrary-HTML passthrough (M13.1 §16).
     */
    public const EMBED_PROVIDERS = ['youtube', 'vimeo'];
}
