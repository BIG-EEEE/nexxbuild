import { router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { Dialog, DialogContent } from '@/components/ui/dialog';

import { ResponsiveImage } from '@/components/marketing/ResponsiveImage';
interface ResultItem {
    title: string;
    subtitle: string | null;
    url: string;
    image: string | null;
}

interface ResultGroup {
    type: 'service' | 'project' | 'product' | 'pricing' | 'post' | 'page' | string;
    items: ResultItem[];
}

const TYPE_LABELS: Record<string, string> = {
    service: 'Services',
    project: 'Work',
    product: 'Products',
    pricing: 'Pricing',
    post: 'Blog',
    page: 'Pages',
};

/**
 * The site's one global search entry point — a modal, not a page (M12.1).
 * Every content type it searches (services, work, products, pricing) is
 * filtered server-side through the exact same public-visibility scope its
 * own listing page already uses; this component only renders whatever
 * comes back.
 */
export function SearchModal({
    open,
    onOpenChange,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent size="lg" className="p-0 sm:p-0" aria-describedby={undefined}>
                {open && <SearchModalBody onClose={() => onOpenChange(false)} />}
            </DialogContent>
        </Dialog>
    );
}

function SearchModalBody({ onClose }: { onClose: () => void }) {
    const [term, setTerm] = useState('');
    const [groups, setGroups] = useState<ResultGroup[]>([]);
    const [status, setStatus] = useState<'idle' | 'loading' | 'ready' | 'error'>('idle');
    const [activeIndex, setActiveIndex] = useState(0);
    const [retryTick, setRetryTick] = useState(0);
    const inputRef = useRef<HTMLInputElement>(null);
    const requestId = useRef(0);

    useEffect(() => {
        const timeout = setTimeout(() => inputRef.current?.focus(), 30);
        return () => clearTimeout(timeout);
    }, []);

    const flatItems = useMemo(() => groups.flatMap((g) => g.items), [groups]);

    useEffect(() => {
        const trimmed = term.trim();

        if (trimmed.length < 2) {
            return;
        }

        const id = ++requestId.current;
        const timeout = setTimeout(() => {
            setStatus('loading');
            fetch(`/search?q=${encodeURIComponent(trimmed)}`, { headers: { Accept: 'application/json' } })
                .then((res) => {
                    if (!res.ok) throw new Error('Search failed');
                    return res.json();
                })
                .then((data: { groups: ResultGroup[] }) => {
                    if (id !== requestId.current) return;
                    setGroups(data.groups);
                    setActiveIndex(0);
                    setStatus('ready');
                })
                .catch(() => {
                    if (id !== requestId.current) return;
                    setGroups([]);
                    setStatus('error');
                });
        }, 200);

        return () => clearTimeout(timeout);
    }, [term, retryTick]);

    function select(item: ResultItem) {
        onClose();
        router.visit(item.url);
    }

    function onKeyDown(e: React.KeyboardEvent<HTMLInputElement>) {
        if (flatItems.length === 0) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            setActiveIndex((i) => (i + 1) % flatItems.length);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActiveIndex((i) => (i - 1 + flatItems.length) % flatItems.length);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const item = flatItems[activeIndex];
            if (item) select(item);
        }
    }

    const trimmed = term.trim();
    let itemCursor = -1;

    return (
        <>
            <div className="flex items-center gap-3 border-b border-divider px-5 py-4">
                <Search size={18} className="shrink-0 text-dim" />
                <input
                    ref={inputRef}
                    type="text"
                    value={term}
                    onChange={(e) => setTerm(e.target.value)}
                    onKeyDown={onKeyDown}
                    placeholder="Search KMD"
                    aria-label="Search"
                    autoComplete="off"
                    className="w-full bg-transparent text-sm text-ink outline-none placeholder:text-dim"
                />
                {term !== '' && (
                    <button
                        type="button"
                        onClick={() => {
                            setTerm('');
                            inputRef.current?.focus();
                        }}
                        aria-label="Clear search"
                        className="shrink-0 rounded-full p-1 text-dim hover:bg-canvas hover:text-ink"
                    >
                        <X size={14} />
                    </button>
                )}
                <span className="hidden shrink-0 rounded border border-divider px-1.5 py-0.5 font-mono text-[10px] text-dim sm:inline">
                    ESC
                </span>
            </div>

            <div className="max-h-[60vh] overflow-y-auto p-2" role="listbox" aria-label="Search results">
                {trimmed === '' && <p className="px-3 py-8 text-center text-sm text-muted">Search KMD.</p>}

                {trimmed !== '' && trimmed.length < 2 && (
                    <p className="px-3 py-8 text-center text-sm text-muted">Keep typing…</p>
                )}

                {trimmed.length >= 2 && status === 'loading' && (
                    <div className="space-y-2 p-2">
                        {[0, 1, 2].map((i) => (
                            <div key={i} className="h-11 animate-pulse rounded-md bg-canvas" />
                        ))}
                    </div>
                )}

                {trimmed.length >= 2 && status === 'error' && (
                    <div className="px-3 py-8 text-center">
                        <p className="text-sm text-muted">Search is temporarily unavailable.</p>
                        <button
                            type="button"
                            onClick={() => setRetryTick((t) => t + 1)}
                            className="mt-2 text-sm font-medium text-accent hover:underline"
                        >
                            Try again
                        </button>
                    </div>
                )}

                {trimmed.length >= 2 && status === 'ready' && flatItems.length === 0 && (
                    <p className="px-3 py-8 text-center text-sm text-muted">
                        No results found. Try a different search term.
                    </p>
                )}

                {trimmed.length >= 2 &&
                    status === 'ready' &&
                    groups.map((group) => (
                        <div key={group.type} className="mb-2">
                            <p className="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-dim">
                                {TYPE_LABELS[group.type] ?? group.type}
                            </p>
                            {group.items.map((item) => {
                                itemCursor += 1;
                                const isActive = itemCursor === activeIndex;

                                return (
                                    <button
                                        key={`${group.type}-${item.url}-${item.title}`}
                                        type="button"
                                        role="option"
                                        aria-selected={isActive}
                                        onMouseEnter={() => setActiveIndex(itemCursor)}
                                        onClick={() => select(item)}
                                        className={`flex w-full items-center gap-3 rounded-md px-3 py-2 text-left transition-colors ${
                                            isActive ? 'bg-canvas' : 'hover:bg-canvas'
                                        }`}
                                    >
                                        {item.image && (
                                            <ResponsiveImage
                                                sizes="36px"
                                                src={item.image}
                                                alt=""
                                                className="h-9 w-9 shrink-0 rounded-md object-cover"
                                            />
                                        )}
                                        <span className="min-w-0 flex-1">
                                            <span className="block truncate text-sm font-medium text-ink">
                                                {item.title}
                                            </span>
                                            {item.subtitle && (
                                                <span className="block truncate text-xs text-muted">
                                                    {item.subtitle}
                                                </span>
                                            )}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    ))}
            </div>
        </>
    );
}
