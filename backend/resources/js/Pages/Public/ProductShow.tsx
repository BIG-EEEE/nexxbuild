import { Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    ArrowUpRight,
    Minus,
    Package,
    Plus,
    ShieldCheck,
    Sparkles,
} from 'lucide-react';
import { useState } from 'react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/formatPrice';
import { type Product } from '@/types/models';

export default function ProductShow({
    product,
    relatedProducts,
    seo,
}: {
    product: Product;
    relatedProducts: Product[];
    seo: {
        title: string | null;
        description: string | null;
        path: string;
        image: string | null;
        robots: string;
    };
}) {
    const images = [product.featured_image, ...(product.gallery ?? [])].filter((src): src is string => !!src);
    const [activeImage, setActiveImage] = useState(images[0] ?? null);
    const [quantity, setQuantity] = useState(1);
    const [adding, setAdding] = useState(false);
    const onSale = product.sale_price !== null && Number(product.sale_price) < Number(product.price);

    const addToCart = (redirectToCheckout: boolean) => {
        setAdding(true);
        router.post(
            `/cart/items/${product.slug}`,
            { quantity },
            {
                preserveScroll: true,
                onFinish: () => setAdding(false),
                onSuccess: () => {
                    if (redirectToCheckout) router.visit('/checkout');
                },
            },
        );
    };

    return (
        <PublicLayout>
            <Seo
                title={seo.title ?? product.name}
                description={seo.description ?? product.short_description ?? undefined}
                path={seo.path}
                image={seo.image ?? undefined}
            />

            <section className="mx-auto lg:max-w-[85vw] px-5 pb-16 pt-16 lg:px-8 lg:pt-24">
                <Reveal>
                    <Link
                        href="/shop"
                        className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
                    >
                        <ArrowLeft size={14} />
                        All products
                    </Link>
                </Reveal>

                <div className="mt-8 grid grid-cols-1 gap-12 lg:grid-cols-2 lg:items-start">
                    <Reveal delay={60}>
                        <div className="relative aspect-[4/3] w-full overflow-hidden rounded-[20px] border border-divider bg-canvas">
                            {activeImage ? (
                                <img src={activeImage} alt="" className="h-full w-full object-cover" />
                            ) : (
                                <div className="flex h-full w-full items-center justify-center bg-gradient-to-br from-canvas to-surface">
                                    <Package size={48} className="text-dim" strokeWidth={1.5} />
                                </div>
                            )}
                            {product.is_featured && (
                                <span className="absolute left-4 top-4 inline-flex items-center gap-1 rounded-full bg-accent px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-accent-ink shadow-sm">
                                    <Sparkles size={11} />
                                    Featured
                                </span>
                            )}
                        </div>
                        {images.length > 1 && (
                            <div className="mt-4 grid grid-cols-4 gap-3">
                                {images.map((path) => (
                                    <button
                                        key={path}
                                        type="button"
                                        onClick={() => setActiveImage(path)}
                                        aria-label="View image"
                                        aria-current={activeImage === path ? 'true' : undefined}
                                        className={`aspect-square w-full overflow-hidden rounded-[12px] border transition-colors ${
                                            activeImage === path
                                                ? 'border-accent'
                                                : 'border-divider hover:border-muted'
                                        }`}
                                    >
                                        <img src={path} alt="" className="h-full w-full object-cover" />
                                    </button>
                                ))}
                            </div>
                        )}
                    </Reveal>

                    <Reveal delay={100}>
                        <div className="neu rounded-[20px] p-7 sm:p-8">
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

                            <h1 className="mt-4 font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                                {product.name}
                            </h1>
                            {product.short_description && (
                                <p className="mt-3 text-lg text-muted">{product.short_description}</p>
                            )}

                            <div className="mt-6 flex items-baseline gap-3">
                                <p className="font-display text-3xl font-semibold tracking-tight">
                                    {formatPrice(product.sale_price ?? product.price, product.currency)}
                                </p>
                                {onSale && (
                                    <p className="text-lg font-normal text-dim line-through">
                                        {formatPrice(product.price, product.currency)}
                                    </p>
                                )}
                            </div>

                            {product.purchase_enabled ? (
                                <div className="mt-7 flex flex-col gap-3">
                                    <div className="flex items-center gap-3">
                                        <div className="inline-flex items-center rounded-full border border-divider">
                                            <button
                                                type="button"
                                                onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                                                disabled={quantity <= 1}
                                                aria-label="Decrease quantity"
                                                className="flex h-11 w-11 items-center justify-center rounded-full text-ink transition-colors hover:bg-canvas disabled:opacity-30"
                                            >
                                                <Minus size={14} />
                                            </button>
                                            <span className="w-8 text-center text-sm font-medium tabular-nums">
                                                {quantity}
                                            </span>
                                            <button
                                                type="button"
                                                onClick={() => setQuantity((q) => Math.min(20, q + 1))}
                                                disabled={quantity >= 20}
                                                aria-label="Increase quantity"
                                                className="flex h-11 w-11 items-center justify-center rounded-full text-ink transition-colors hover:bg-canvas disabled:opacity-30"
                                            >
                                                <Plus size={14} />
                                            </button>
                                        </div>
                                        <Button
                                            size="lg"
                                            disabled={adding}
                                            onClick={() => addToCart(false)}
                                            className="flex-1 justify-center"
                                        >
                                            Add to cart
                                        </Button>
                                    </div>
                                    <button
                                        type="button"
                                        disabled={adding}
                                        onClick={() => addToCart(true)}
                                        className="inline-flex items-center justify-center gap-1.5 text-sm font-medium text-accent hover:underline disabled:opacity-50"
                                    >
                                        Buy now
                                        <ArrowRight size={14} />
                                    </button>
                                </div>
                            ) : (
                                <div className="mt-7">
                                    <Button
                                        asChild
                                        size="lg"
                                        variant="secondary"
                                        className="w-full justify-center"
                                    >
                                        <Link href="/contact">Get in touch</Link>
                                    </Button>
                                </div>
                            )}

                            {product.purchase_enabled && (
                                <p className="mt-4 flex items-center justify-center gap-1.5 text-xs text-dim">
                                    <ShieldCheck size={13} />
                                    Secure checkout via Paystack
                                </p>
                            )}

                            {product.description && (
                                <p className="mt-8 whitespace-pre-line border-t border-divider pt-6 text-sm leading-relaxed text-muted">
                                    {product.description}
                                </p>
                            )}
                        </div>
                    </Reveal>
                </div>
            </section>

            {relatedProducts.length > 0 && (
                <section className="border-t border-divider">
                    <div className="mx-auto lg:max-w-[85vw] px-5 py-16 lg:px-8 lg:py-20">
                        <h2 className="font-display text-2xl font-semibold tracking-tight">
                            Related products
                        </h2>
                        <div className="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-3">
                            {relatedProducts.map((related) => (
                                <Link
                                    key={related.slug}
                                    href={`/shop/${related.slug}`}
                                    className="group neu flex flex-col overflow-hidden rounded-[16px] transition-[transform,box-shadow] duration-300 hover:-translate-y-1"
                                >
                                    <div className="aspect-[16/10] w-full overflow-hidden bg-canvas">
                                        {related.featured_image ? (
                                            <img
                                                src={related.featured_image}
                                                alt=""
                                                loading="lazy"
                                                className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                            />
                                        ) : (
                                            <div className="flex h-full w-full items-center justify-center bg-gradient-to-br from-canvas to-surface">
                                                <Package size={24} className="text-dim" strokeWidth={1.5} />
                                            </div>
                                        )}
                                    </div>
                                    <div className="flex flex-1 flex-col p-6">
                                        <span className="flex items-start gap-1.5 font-semibold tracking-tight">
                                            <span>{related.name}</span>
                                            <ArrowUpRight
                                                size={15}
                                                className="mt-0.5 shrink-0 text-dim opacity-0 transition-opacity group-hover:opacity-100"
                                            />
                                        </span>
                                        <p className="mt-1.5 text-sm text-muted">
                                            {formatPrice(
                                                related.sale_price ?? related.price,
                                                related.currency,
                                            )}
                                        </p>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </div>
                </section>
            )}
        </PublicLayout>
    );
}
