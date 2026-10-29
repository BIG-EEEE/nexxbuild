import { Link, router } from '@inertiajs/react';
import { ArrowRight, Minus, Package, Plus, ShoppingCart, Trash2 } from 'lucide-react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { Button } from '@/components/ui/button';
import { formatPrice } from '@/lib/formatPrice';
import { type CartLine, type PricingCurrency } from '@/types/models';

function QuantityStepper({ line }: { line: CartLine }) {
    const setQuantity = (quantity: number) => {
        router.patch(`/cart/items/${line.product.slug}`, { quantity }, { preserveScroll: true });
    };

    return (
        <div className="inline-flex items-center rounded-full border border-divider">
            <button
                type="button"
                onClick={() => setQuantity(line.quantity - 1)}
                disabled={line.quantity <= 1}
                aria-label="Decrease quantity"
                className="flex h-8 w-8 items-center justify-center rounded-full text-ink transition-colors hover:bg-canvas disabled:opacity-30"
            >
                <Minus size={13} />
            </button>
            <span className="w-8 text-center text-sm font-medium tabular-nums">{line.quantity}</span>
            <button
                type="button"
                onClick={() => setQuantity(line.quantity + 1)}
                disabled={line.quantity >= 20}
                aria-label="Increase quantity"
                className="flex h-8 w-8 items-center justify-center rounded-full text-ink transition-colors hover:bg-canvas disabled:opacity-30"
            >
                <Plus size={13} />
            </button>
        </div>
    );
}

export default function Cart({
    items,
    subtotal,
    currency,
}: {
    items: CartLine[];
    subtotal: string;
    currency: PricingCurrency | null;
}) {
    const removeItem = (line: CartLine) => {
        router.delete(`/cart/items/${line.product.slug}`, { preserveScroll: true });
    };

    return (
        <PublicLayout>
            <Seo title="Your cart" path="/cart" robots="noindex" />

            <section className="mx-auto max-w-3xl px-5 py-16 lg:py-24">
                <Reveal>
                    <h1 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                        Your cart
                    </h1>
                </Reveal>

                {items.length === 0 ? (
                    <Reveal delay={60}>
                        <div className="neu mt-8 flex flex-col items-center gap-3 rounded-[20px] px-8 py-16 text-center">
                            <ShoppingCart size={28} className="text-dim" strokeWidth={1.5} />
                            <p className="text-muted">Your cart is empty.</p>
                            <Button asChild className="mt-2">
                                <Link href="/shop">
                                    Browse products
                                    <ArrowRight size={16} />
                                </Link>
                            </Button>
                        </div>
                    </Reveal>
                ) : (
                    <>
                        <Reveal delay={60}>
                            <div className="mt-8 flex flex-col divide-y divide-divider rounded-[20px] border border-divider">
                                {items.map((line) => (
                                    <div
                                        key={line.product.slug}
                                        className="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:gap-4"
                                    >
                                        <div className="flex items-center gap-4">
                                            <div className="h-16 w-16 shrink-0 overflow-hidden rounded-[12px] bg-canvas">
                                                {line.product.featured_image ? (
                                                    <img
                                                        src={line.product.featured_image}
                                                        alt=""
                                                        className="h-full w-full object-cover"
                                                    />
                                                ) : (
                                                    <div className="flex h-full w-full items-center justify-center">
                                                        <Package
                                                            size={18}
                                                            className="text-dim"
                                                            strokeWidth={1.5}
                                                        />
                                                    </div>
                                                )}
                                            </div>

                                            <div className="min-w-0 flex-1">
                                                <Link
                                                    href={`/shop/${line.product.slug}`}
                                                    className="font-medium tracking-tight text-ink hover:underline"
                                                >
                                                    {line.product.name}
                                                </Link>
                                                <p className="mt-0.5 text-sm text-dim">
                                                    {formatPrice(
                                                        line.product.sale_price ?? line.product.price,
                                                        line.product.currency,
                                                    )}{' '}
                                                    each
                                                </p>
                                            </div>

                                            <button
                                                type="button"
                                                onClick={() => removeItem(line)}
                                                aria-label={`Remove ${line.product.name}`}
                                                className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-dim transition-colors hover:bg-canvas hover:text-red-500 sm:hidden"
                                            >
                                                <Trash2 size={15} />
                                            </button>
                                        </div>

                                        <div className="flex items-center justify-between gap-4 sm:ml-auto sm:justify-end">
                                            <QuantityStepper line={line} />

                                            <p className="shrink-0 text-right text-sm font-semibold tracking-tight sm:w-20">
                                                {formatPrice(line.subtotal, line.product.currency)}
                                            </p>

                                            <button
                                                type="button"
                                                onClick={() => removeItem(line)}
                                                aria-label={`Remove ${line.product.name}`}
                                                className="hidden h-9 w-9 shrink-0 items-center justify-center rounded-full text-dim transition-colors hover:bg-canvas hover:text-red-500 sm:flex"
                                            >
                                                <Trash2 size={15} />
                                            </button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </Reveal>

                        <Reveal delay={100}>
                            <div className="neu mt-6 flex items-center justify-between rounded-[16px] p-6">
                                <div>
                                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                                        Subtotal
                                    </p>
                                    <p className="mt-1 font-display text-2xl font-semibold tracking-tight">
                                        {currency ? formatPrice(subtotal, currency) : subtotal}
                                    </p>
                                </div>
                                <Button asChild size="lg">
                                    <Link href="/checkout">
                                        Checkout
                                        <ArrowRight size={16} />
                                    </Link>
                                </Button>
                            </div>
                        </Reveal>
                    </>
                )}
            </section>
        </PublicLayout>
    );
}
