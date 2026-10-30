import { Link, router, usePage } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { type Service } from '@/types/models';

type AdminService = Service & { technologies_count: number; faqs_count: number };

const STATUS_STYLES: Record<string, string> = {
    published: 'bg-emerald-500/10 text-emerald-500',
    draft: 'bg-amber-500/10 text-amber-500',
    archived: 'bg-dim/10 text-dim',
};

export default function ServicesIndex({ services }: { services: AdminService[] }) {
    const { frontendUrl } = usePage<{ frontendUrl: string }>().props;
    function destroy(service: AdminService) {
        if (!confirm(`Delete "${service.name}"? This cannot be undone.`)) return;
        router.delete(`/portal/admin/website/services/${service.slug}`, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">Services</h1>
                    <p className="mt-1 text-sm text-muted">
                        {services.length} service{services.length === 1 ? '' : 's'} — controls what appears on
                        /services.
                    </p>
                </div>
                <Button asChild size="sm">
                    <Link href="/portal/admin/website/services/create">
                        <Plus size={16} />
                        New service
                    </Link>
                </Button>
            </div>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {services.length === 0 && <p className="p-6 text-sm text-muted">No services yet.</p>}
                {services.map((service) => (
                    <div
                        key={service.id}
                        role="button"
                        tabIndex={0}
                        onClick={() => router.visit(`/portal/admin/website/services/${service.slug}/edit`)}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter' || e.key === ' ') {
                                e.preventDefault();
                                router.visit(`/portal/admin/website/services/${service.slug}/edit`);
                            }
                        }}
                        className="flex cursor-pointer flex-col gap-3 p-5 transition-colors hover:bg-canvas sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div className="flex items-center gap-4">
                            <span className="font-mono text-xs text-dim">
                                {String(service.order).padStart(2, '0')}
                            </span>
                            <div>
                                <div className="flex items-center gap-2">
                                    <Link
                                        href={`/portal/admin/website/services/${service.slug}/edit`}
                                        onClick={(e) => e.stopPropagation()}
                                        className="font-semibold tracking-tight hover:text-accent"
                                    >
                                        {service.name}
                                    </Link>
                                    {service.is_featured && (
                                        <span className="rounded-full bg-accent/10 px-2 py-0.5 text-[11px] font-medium text-accent">
                                            Featured
                                        </span>
                                    )}
                                    <span
                                        className={`rounded-full px-2 py-0.5 text-[11px] font-medium capitalize ${STATUS_STYLES[service.status]}`}
                                    >
                                        {service.status}
                                    </span>
                                </div>
                                <p className="mt-0.5 text-sm text-muted">
                                    {service.technologies_count} technologies · {service.faqs_count} FAQs
                                </p>
                            </div>
                        </div>
                        <div className="flex items-center gap-3">
                            {service.status === 'published' && (
                                <a
                                    href={`${frontendUrl}/services/${service.slug}`}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    onClick={(e) => e.stopPropagation()}
                                    className="text-sm text-muted hover:text-ink"
                                >
                                    View live
                                </a>
                            )}
                            <Link
                                href={`/portal/admin/website/services/${service.slug}/edit`}
                                onClick={(e) => e.stopPropagation()}
                                className="text-sm text-muted hover:text-ink"
                            >
                                Edit
                            </Link>
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    destroy(service);
                                }}
                                className="inline-flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label={`Delete ${service.name}`}
                            >
                                <Trash2 size={15} />
                            </button>
                        </div>
                    </div>
                ))}
            </div>
        </PortalLayout>
    );
}
