import { Link, router } from '@inertiajs/react';
import { ArrowRight, ArrowUpRight, Package, ShoppingCart, Sparkles } from 'lucide-react';
import { useState } from 'react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/formatPrice';
import { type Product, type ProductCategory } from '@/types/models';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
function ProductCard({ product, delay }: { product: Product; delay: number }) {
    const [adding, setAdding] = useState(false);
    const onSale = product.sale_price !== null && Number(product.sale_price) < Number(product.price);

    const addToCart = () => {
        setAdding(true);
        router.post(
            `/cart/items/${product.slug}`,
            { quantity: 1 },
            { preserveScroll: true, onFinish: () => setAdding(false) },
        );
    };

    return (
        <Reveal delay={delay} className="h-full">
            <div className="group neu relative flex h-full flex-col overflow-hidden rounded-[20px] transition-[transform,box-shadow] duration-300 hover:-translate-y-1">
                {product.is_featured && (
                    <span className="absolute left-4 top-4 z-10 inline-flex items-center gap-1 rounded-full bg-accent px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-accent-ink shadow-sm">
                        <Sparkles size={11} />
                        Featured
                    </span>
                )}

                <Link
                    href={`/shop/${product.slug}`}
                    className="aspect-[16/10] w-full overflow-hidden bg-canvas"
                >
                    {product.featured_image ? (
                        <ResponsiveImage
                            sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                            src={product.featured_image}
                            alt=""
                            loading="lazy"
                            className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                        />
                    ) : (
                        <div className="flex h-full w-full items-center justify-center bg-gradient-to-br from-canvas to-surface">
                            <Package size={32} className="text-dim" strokeWidth={1.5} />
                        </div>
                    )}
                </Link>

                <div className="flex flex-1 flex-col p-7">
                    <div className="flex flex-wrap items-center gap-2">
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-accent/10 px-3 py-1 font-mono text-[11px] uppercase tracking-wider text-accent">
                            {product.purchase_enabled
                                ? 'Available'
                                : (product.availability_note ?? 'Coming soon')}
                        </span>
                        {product.category && (
                            <span className="text-[11px] font-medium uppercase tracking-wider text-dim">
                                {product.category.name}
                            </span>
                        )}
                    </div>

                    <Link
                        href={`/shop/${product.slug}`}
                        className="mt-3 flex items-start gap-1.5 font-display text-xl font-semibold tracking-tight"
                    >
                        <span>{product.name}</span>
                        <ArrowUpRight
                            size={18}
                            className="mt-1 shrink-0 text-dim opacity-0 transition-opacity group-hover:opacity-100"
                        />
                    </Link>
                    {product.short_description && (
                        <p className="mt-1.5 line-clamp-2 text-sm text-muted">{product.short_description}</p>
                    )}

                    <div className="mt-auto flex items-end justify-between gap-3 pt-5">
                        <div className="flex items-baseline gap-2">
                            <p className="font-display text-lg font-semibold tracking-tight">
                                {formatPrice(product.sale_price ?? product.price, product.currency)}
                            </p>
                            {onSale && (
                                <p className="text-sm text-dim line-through">
                                    {formatPrice(product.price, product.currency)}
                                </p>
                            )}
                        </div>
                        {product.purchase_enabled && (
                            <button
                                type="button"
                                onClick={addToCart}
                                disabled={adding}
                                aria-label={`Add ${product.name} to cart`}
                                className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-divider text-ink transition-colors hover:border-accent hover:text-accent disabled:opacity-50"
                            >
                                <ShoppingCart size={15} />
                            </button>
                        )}
                    </div>
                </div>
            </div>
        </Reveal>
    );
}

export default function Shop({
    products,
    seo,
}: {
    products: Product[];
    categories: ProductCategory[];
    seo: { title: string; description: string; path: string };
}) {
    return (
        <PublicLayout>
            <Seo title={seo.title} description={seo.description} path={seo.path} />

            <section className="mx-auto w-full px-5 pb-8 pt-16 text-center sm:px-6 lg:max-w-[85vw] lg:pt-24">
                <Reveal delay={80}>
                    <h1 className="font-display text-4xl font-semibold tracking-tight sm:text-5xl">
                        Software we build for ourselves.
                    </h1>
                </Reveal>
                <Reveal delay={140}>
                    <p className="mx-auto mt-5 max-w-lg text-lg leading-relaxed text-muted">
                        Not only client work — here&apos;s what KMD ships under its own name.
                    </p>
                </Reveal>
            </section>

            {products.length === 0 ? (
                <section className="mx-auto lg:max-w-[85vw] px-5 py-20 text-center lg:px-8 lg:py-28">
                    <Reveal>
                        <p className="mx-auto max-w-md text-muted">
                            The store isn&apos;t open yet — this is where our own products will live once
                            they&apos;re ready to ship.
                        </p>
                        <Button asChild className="mt-6">
                            <Link href="/contact">Get in touch</Link>
                        </Button>
                    </Reveal>
                </section>
            ) : (
                <div className="mx-auto lg:max-w-[85vw] px-5 py-10 lg:px-8 lg:py-16">
                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {products.map((product, i) => (
                            <ProductCard key={product.slug} product={product} delay={Math.min(i * 40, 200)} />
                        ))}
                    </div>
                </div>
            )}

            <section className="mx-auto lg:max-w-[85vw] px-5 py-20 text-center lg:px-8 lg:py-28">
                <Reveal>
                    <p className="mx-auto max-w-md text-muted">
                        Want to know when a KMD product ships, or need custom software in the meantime?
                    </p>
                    <Link
                        href="/contact"
                        className="mt-6 inline-flex items-center gap-2 font-display text-lg font-semibold tracking-tight text-accent hover:underline"
                    >
                        Get in touch
                        <ArrowRight size={18} />
                    </Link>
                </Reveal>
            </section>
        </PublicLayout>
    );
}
