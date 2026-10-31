import { Link } from '@inertiajs/react';
import { products } from '@/data/products';

/**
 * "KMD uses the same engineering capabilities to build its own products" —
 * only renders where a real relationship exists (M3 §19); never forced.
 */
export function RelatedProducts({ serviceSlug }: { serviceSlug: string }) {
    const related = products.filter((p) => p.relatedServiceSlugs.includes(serviceSlug));

    if (related.length === 0) return null;

    return (
        <div>
            <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                Built with these same capabilities
            </p>
            <div className="mt-4 flex flex-col gap-3">
                {related.map((product) => (
                    <Link
                        key={product.slug}
                        href="/shop"
                        className="neu-subtle flex items-center justify-between gap-3 rounded-[12px] px-4 py-3 text-sm transition-colors hover:bg-canvas/60"
                    >
                        <span className="font-medium text-ink">{product.name}</span>
                        <span className="text-xs text-dim">{product.tagline}</span>
                    </Link>
                ))}
            </div>
        </div>
    );
}
