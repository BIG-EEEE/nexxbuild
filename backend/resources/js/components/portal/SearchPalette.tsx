import { router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { Dialog, DialogContent } from '@/components/ui/dialog';

interface ResultItem {
    title: string;
    subtitle: string | null;
    url: string;
}

interface ResultGroup {
    category: string;
    items: ResultItem[];
}

/**
 * One search surface for both staff and clients — what shows up is
 * entirely decided server-side by PortalSearchService, this component
 * just renders whatever groups come back (M12.1).
 *
 * The input/results live in a body only mounted while `open` — remounting
 * on every open resets its local state for free, instead of an effect
 * that has to reset it manually on close.
 */
export function SearchPalette({
    open,
    onOpenChange,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                size="lg"
                className="p-0 sm:max-w-2xl sm:p-0 lg:max-w-3xl"
                aria-describedby={undefined}
            >
                {open && <SearchPaletteBody onClose={() => onOpenChange(false)} />}
            </DialogContent>
        </Dialog>
    );
}

function SearchPaletteBody({ onClose }: { onClose: () => void }) {
    const [term, setTerm] = useState('');
    const [groups, setGroups] = useState<ResultGroup[]>([]);
    const [status, setStatus] = useState<'idle' | 'loading' | 'ready' | 'error'>('idle');
    const [activeIndex, setActiveIndex] = useState(0);
    const inputRef = useRef<HTMLInputElement>(null);
    const requestId = useRef(0);

    useEffect(() => {
        // Radix moves focus to the dialog content before this input exists
        // in some render passes — a tick after mount avoids losing focus.
        const timeout = setTimeout(() => inputRef.current?.focus(), 30);
        return () => clearTimeout(timeout);
    }, []);

    const flatItems = useMemo(() => groups.flatMap((g) => g.items), [groups]);

    useEffect(() => {
        if (term.trim() === '') {
            return;
        }

        const id = ++requestId.current;
        const timeout = setTimeout(() => {
            setStatus('loading');
            fetch(`/portal/search-api?q=${encodeURIComponent(term)}`, {
                headers: { Accept: 'application/json' },
            })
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
    }, [term]);

    function go(item: ResultItem) {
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
            if (item) go(item);
        }
    }

    const trimmed = term.trim();
    const expanded = trimmed !== '';
    let itemCursor = -1;

    return (
        <div className="flex flex-col">
            <form
                onSubmit={(e) => e.preventDefault()}
                role="search"
                // Extra right padding clears DialogContent's own absolutely-
                // positioned close button (top-5 right-5, 36px) — without it
                // the search row's clear button sits right under it.
                className="p-4 pr-14 sm:p-6 sm:pr-16"
                aria-label="Search the portal"
            >
                <label htmlFor="portal-search-input" className="sr-only">
                    Search
                </label>
                <div className="neu-subtle flex items-center gap-3 rounded-2xl bg-canvas px-4 py-3.5 sm:px-5 sm:py-4">
                    <Search size={20} className="shrink-0 text-dim" />
                    <input
                        ref={inputRef}
                        id="portal-search-input"
                        type="search"
                        value={term}
                        onChange={(e) => setTerm(e.target.value)}
                        onKeyDown={onKeyDown}
                        placeholder="Search clients, projects, orders…"
                        autoComplete="off"
                        className="w-full bg-transparent text-base text-ink outline-none placeholder:text-dim"
                    />
                    {term !== '' && (
                        <button
                            type="button"
                            onClick={() => {
                                setTerm('');
                                inputRef.current?.focus();
                            }}
                            aria-label="Clear search"
                            className="shrink-0 rounded-full p-1.5 text-dim hover:bg-surface hover:text-ink"
                        >
                            <X size={16} />
                        </button>
                    )}
                </div>
            </form>

            {/* Grid-rows collapse trick — animates height without a JS
                measurement, and collapses to zero rather than unmounting so
                the transition itself is what's disabled under
                prefers-reduced-motion, not the content swap. */}
            <div
                className={`grid transition-[grid-template-rows] duration-200 ease-out motion-reduce:transition-none ${
                    expanded ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'
                }`}
            >
                <div className="overflow-hidden">
                    <div
                        className="max-h-[55vh] overflow-y-auto border-t border-divider p-2 sm:max-h-[60vh]"
                        role="listbox"
                        aria-label="Search results"
                    >
                        {status === 'loading' && (
                            <div className="space-y-2 p-2">
                                {[0, 1, 2].map((i) => (
                                    <div key={i} className="h-12 animate-pulse rounded-lg bg-canvas" />
                                ))}
                            </div>
                        )}

                        {status === 'error' && (
                            <p className="px-3 py-6 text-center text-sm text-muted">
                                Search is temporarily unavailable.
                            </p>
                        )}

                        {status === 'ready' && flatItems.length === 0 && (
                            <p className="px-3 py-6 text-center text-sm text-muted">
                                No results for &quot;{term}&quot;.
                            </p>
                        )}

                        {status === 'ready' &&
                            groups.map((group) => (
                                <div key={group.category} className="mb-2">
                                    <p className="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-dim">
                                        {group.category}
                                    </p>
                                    {group.items.map((item) => {
                                        itemCursor += 1;
                                        const isActive = itemCursor === activeIndex;

                                        return (
                                            <button
                                                key={`${group.category}-${item.title}-${item.url}`}
                                                type="button"
                                                role="option"
                                                aria-selected={isActive}
                                                onMouseEnter={() => setActiveIndex(itemCursor)}
                                                onClick={() => go(item)}
                                                className={`flex w-full min-w-0 flex-col items-start rounded-lg px-3 py-2.5 text-left transition-colors ${
                                                    isActive ? 'bg-canvas' : 'hover:bg-canvas'
                                                }`}
                                            >
                                                <span className="w-full truncate text-sm font-medium text-ink">
                                                    {item.title}
                                                </span>
                                                {item.subtitle && (
                                                    <span className="w-full truncate text-xs text-muted">
                                                        {item.subtitle}
                                                    </span>
                                                )}
                                            </button>
                                        );
                                    })}
                                </div>
                            ))}
                    </div>
                </div>
            </div>

            {!expanded && (
                <p className="px-6 pb-6 text-sm text-muted sm:px-8">
                    Start typing to search everything you have access to.
                </p>
            )}
        </div>
    );
}
