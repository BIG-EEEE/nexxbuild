import { Head } from '@inertiajs/react';

/**
 * `JSON.stringify` never escapes `<`, `>`, or `&` — and Inertia's `<Head>`
 * reconciliation re-parses the serialized tag as HTML (`innerHTML`), not
 * `textContent`. Without this, a literal `</script>` inside any
 * interpolated string field (e.g. a blog post's title/excerpt) would
 * terminate the script element early and let the remaining "JSON" execute
 * as HTML/script (M16 security audit — real stored-XSS finding, since an
 * Admin/Super Admin-authored post title reaches this unsanitized).
 */
function safeJsonLd(data: Record<string, unknown>): string {
    return JSON.stringify({ '@context': 'https://schema.org', ...data })
        .replace(/</g, '\\u003c')
        .replace(/>/g, '\\u003e')
        .replace(/&/g, '\\u0026');
}

/**
 * One `<script type="application/ld+json">` per call, built only from
 * data the page actually has — never fabricated ratings, reviews, or
 * fields the schema type doesn't apply to (M13 §12). Wrapped in its own
 * `<Head>` so it lands in `<head>` alongside the `Seo` component's tags —
 * Inertia merges multiple `<Head>` usages on the same page.
 */
export function StructuredData({ data }: { data: Record<string, unknown> }) {
    return (
        <Head>
            <script type="application/ld+json">{safeJsonLd(data)}</script>
        </Head>
    );
}
