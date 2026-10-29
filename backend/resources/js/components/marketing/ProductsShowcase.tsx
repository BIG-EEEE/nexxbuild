import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { products } from '@/data/products';
import { Reveal } from '@/components/marketing/Reveal';

export function ProductsShowcase() {
    if (products.length === 0) return null;

    return (
        <section className="border-t border-divider">
            <div className="mx-auto lg:max-w-[85vw] px-5 py-20 lg:px-8 lg:py-28">
                <Reveal>
                    <div className="flex flex-wrap items-end justify-between gap-4">
                        <div className="max-w-xl">
                            <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                                We build our own tools, too
                            </h2>
                            <p className="mt-3 text-muted">
                                Not only client work — KMD ships its own software when we hit a problem worth
                                solving properly.
                            </p>
                        </div>
                        <Link href="/shop" className="text-sm font-medium text-accent hover:underline">
                            See KMD products →
                        </Link>
                    </div>
                </Reveal>

                <div className="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {products.map((product, i) => (
                        <Reveal key={product.slug} delay={i * 60} className="h-full">
                            <div className="neu flex h-full flex-col justify-between gap-6 rounded-[16px] border border-accent/20 bg-surface p-7">
                                <div>
                                    <span className="inline-flex items-center gap-1.5 rounded-full bg-accent/10 px-3 py-1 font-mono text-[11px] uppercase tracking-wider text-accent">
                                        {product.status === 'in-development' ? 'In development' : 'Shipped'}
                                    </span>
                                    <h3 className="mt-4 font-display text-xl font-semibold tracking-tight">
                                        {product.name}
                                    </h3>
                                    <p className="mt-2 text-sm text-muted">{product.tagline}</p>
                                </div>
                                <Link
                                    href={product.href ?? '/shop'}
                                    className="inline-flex shrink-0 items-center gap-2 text-sm font-semibold text-ink hover:text-accent"
                                >
                                    {product.href ? 'View product' : 'See KMD products'}
                                    <ArrowRight size={16} />
                                </Link>
                            </div>
                        </Reveal>
                    ))}
                </div>
            </div>
        </section>
    );
}
