import { Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, XCircle } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Input } from '@/components/ui/input';
import { type Paginated } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type EmailLogEntry = {
    id: number;
    template_key: string;
    recipient_email: string;
    recipient_name: string | null;
    subject: string;
    status: 'sent' | 'failed';
    error_message: string | null;
    client: { id: number; name: string } | null;
    created_at: string;
};

export default function EmailLogIndex({
    logs,
    filters,
}: {
    logs: Paginated<EmailLogEntry>;
    filters: { status?: string; search?: string };
}) {
    const headless = usePage<{ headless?: boolean }>().props.headless ?? false;
    const [search, setSearch] = useState(filters.search ?? '');

    function applyFilter(key: string, value: string) {
        router.get(
            '/portal/admin/communications/email/log',
            { ...filters, [key]: value || undefined },
            { preserveState: true },
        );
    }

    function submitSearch(e: FormEvent) {
        e.preventDefault();
        applyFilter('search', search);
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/communications"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Communications
            </Link>
            <h1 className="mt-3 font-display text-2xl font-semibold tracking-tight">Email log</h1>
            <p className="mt-1 text-sm text-muted">
                Every email this platform has sent or attempted to send.
            </p>

            <div className="mt-6 flex flex-wrap items-center gap-3">
                <form onSubmit={submitSearch} className="min-w-[220px] flex-1">
                    <Input
                        className={inputClasses}
                        placeholder="Search recipient or subject…"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                    />
                </form>
                <select
                    className={`${inputClasses} w-auto`}
                    value={filters.status ?? ''}
                    onChange={(e) => applyFilter('status', e.target.value)}
                >
                    <option value="">All statuses</option>
                    <option value="sent">Sent</option>
                    <option value="failed">Failed</option>
                </select>
            </div>

            <div className="neu mt-6 divide-y divide-divider rounded-[16px]">
                {logs.data.length === 0 && <p className="p-6 text-sm text-muted">No emails logged yet.</p>}
                {logs.data.map((log) => (
                    <div key={log.id} className="flex items-start gap-3 p-5">
                        {log.status === 'failed' ? (
                            <XCircle size={16} className="mt-0.5 shrink-0 text-red-500" />
                        ) : (
                            <CheckCircle2 size={16} className="mt-0.5 shrink-0 text-emerald-500" />
                        )}
                        <div className="min-w-0 flex-1">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <p className="truncate text-sm font-medium text-ink">{log.subject}</p>
                                <span className="shrink-0 text-xs text-dim">
                                    {new Date(log.created_at).toLocaleString()}
                                </span>
                            </div>
                            <p className="mt-0.5 text-xs text-muted">
                                {log.recipient_name ? `${log.recipient_name} · ` : ''}
                                {log.recipient_email}
                                {log.client && (
                                    <>
                                        {' · '}
                                        {headless ? (
                                            <span>{log.client.name}</span>
                                        ) : (
                                            <Link
                                                href={`/portal/admin/clients/${log.client.id}`}
                                                className="text-accent hover:underline"
                                            >
                                                {log.client.name}
                                            </Link>
                                        )}
                                    </>
                                )}
                            </p>
                            {log.status === 'failed' && log.error_message && (
                                <p className="mt-1 text-xs text-red-500">{log.error_message}</p>
                            )}
                        </div>
                    </div>
                ))}
            </div>

            {logs.last_page > 1 && (
                <div className="mt-8 flex flex-wrap items-center justify-center gap-1.5">
                    {logs.links.map((link, i) => (
                        <button
                            key={i}
                            type="button"
                            disabled={!link.url}
                            onClick={() => link.url && router.get(link.url, {}, { preserveState: true })}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                            className={`flex h-9 min-w-9 items-center justify-center rounded-full px-2 text-sm transition-colors disabled:opacity-30 ${
                                link.active ? 'bg-accent text-accent-ink' : 'text-muted hover:text-ink'
                            }`}
                        />
                    ))}
                </div>
            )}
        </PortalLayout>
    );
}
