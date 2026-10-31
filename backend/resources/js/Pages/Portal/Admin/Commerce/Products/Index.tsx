import { Link, router } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { CategoriesTab } from '@/Pages/Portal/Admin/Commerce/Products/CategoriesTab';
import { formatPrice } from '@/lib/formatPrice';
import { type Product, type ProductCategory } from '@/types/models';

export default function ProductsIndex({
    products,
    categories,
}: {
    products: Product[];
    categories: ProductCategory[];
}) {
    function destroy(product: Product) {
        if (!confirm(`Delete "${product.name}"? This can't be undone.`)) return;
        router.delete(`/portal/admin/commerce/products/${product.slug}`, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">Products</h1>
                    <p className="mt-1 text-sm text-muted">
                        What KMD sells — catalogue, pricing, availability.
                    </p>
                </div>
                <Button asChild>
                    <Link href="/portal/admin/commerce/products/create">
                        <Plus size={16} />
                        New product
                    </Link>
                </Button>
            </div>

            <div className="mt-8">
                <Tabs defaultValue="products">
                    <TabsList>
                        <TabsTrigger value="products">Products</TabsTrigger>
                        <TabsTrigger value="categories">Categories</TabsTrigger>
                    </TabsList>

                    <TabsContent value="products">
                        <div className="neu divide-y divide-divider rounded-[16px]">
                            {products.length === 0 && (
                                <p className="p-6 text-sm text-muted">
                                    No products yet — add the first one to start building the shop.
                                </p>
                            )}
                            {products.map((product) => (
                                <div key={product.id} className="flex items-center justify-between gap-4 p-5">
                                    <Link
                                        href={`/portal/admin/commerce/products/${product.slug}/edit`}
                                        className="min-w-0 flex-1"
                                    >
                                        <div className="flex flex-wrap items-center gap-2">
                                            <p className="font-medium text-ink">{product.name}</p>
                                            {!product.is_active && (
                                                <span className="rounded-full bg-dim/10 px-2 py-0.5 text-[11px] font-medium text-dim">
                                                    Hidden
                                                </span>
                                            )}
                                            {!product.purchase_enabled && (
                                                <span className="rounded-full bg-amber-500/10 px-2 py-0.5 text-[11px] font-medium text-amber-500">
                                                    Not purchasable
                                                </span>
                                            )}
                                            {product.is_featured && (
                                                <span className="rounded-full bg-accent/10 px-2 py-0.5 text-[11px] font-medium text-accent">
                                                    Featured
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-0.5 text-sm text-muted">
                                            {formatPrice(
                                                product.sale_price ?? product.price,
                                                product.currency,
                                            )}
                                            {product.category && ` · ${product.category.name}`}
                                            {Boolean(product.order_items_count) &&
                                                ` · ${product.order_items_count} orders`}
                                        </p>
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={() => destroy(product)}
                                        className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                        aria-label={`Delete ${product.name}`}
                                    >
                                        <Trash2 size={15} />
                                    </button>
                                </div>
                            ))}
                        </div>
                    </TabsContent>

                    <TabsContent value="categories">
                        <CategoriesTab categories={categories} />
                    </TabsContent>
                </Tabs>
            </div>
        </PortalLayout>
    );
}
