import { useMemo, useState } from 'react';
import { Search, X } from 'lucide-react';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { ICON_CATEGORIES, ICON_REGISTRY, type IconCategory } from '@/lib/icons';
import { Icon } from '@/components/icons/Icon';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

function PickerDialog({
    open,
    onOpenChange,
    onSelect,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSelect: (key: string) => void;
}) {
    const [search, setSearch] = useState('');
    const [category, setCategory] = useState<IconCategory | 'All'>('All');

    const results = useMemo(() => {
        const term = search.trim().toLowerCase();
        return ICON_REGISTRY.filter((entry) => {
            const matchesCategory = category === 'All' || entry.category === category;
            const matchesSearch =
                !term || entry.key.includes(term) || entry.label.toLowerCase().includes(term);
            return matchesCategory && matchesSearch;
        });
    }, [search, category]);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent size="lg">
                <DialogHeader>
                    <DialogTitle>Choose an icon</DialogTitle>
                    <DialogDescription>Search or browse by category.</DialogDescription>
                </DialogHeader>

                <div className="flex flex-col gap-4">
                    <div className="relative">
                        <Search size={15} className="absolute left-3.5 top-1/2 -translate-y-1/2 text-dim" />
                        <input
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search icons…"
                            className={`${inputClasses} pl-9`}
                            autoFocus
                        />
                    </div>

                    <div className="flex flex-wrap gap-1.5" role="tablist" aria-label="Icon categories">
                        <button
                            type="button"
                            role="tab"
                            aria-selected={category === 'All'}
                            onClick={() => setCategory('All')}
                            className={`rounded-full px-3 py-1 text-xs font-medium transition-colors ${
                                category === 'All'
                                    ? 'bg-accent text-accent-ink'
                                    : 'bg-canvas text-muted hover:text-ink'
                            }`}
                        >
                            All
                        </button>
                        {ICON_CATEGORIES.map((cat) => (
                            <button
                                key={cat}
                                type="button"
                                role="tab"
                                aria-selected={category === cat}
                                onClick={() => setCategory(cat)}
                                className={`rounded-full px-3 py-1 text-xs font-medium transition-colors ${
                                    category === cat
                                        ? 'bg-accent text-accent-ink'
                                        : 'bg-canvas text-muted hover:text-ink'
                                }`}
                            >
                                {cat}
                            </button>
                        ))}
                    </div>

                    <div className="max-h-[45vh] overflow-y-auto">
                        {results.length === 0 && (
                            <div className="py-16 text-center">
                                <p className="text-sm font-medium">No icons found</p>
                                <p className="mt-1 text-sm text-muted">
                                    Try a different search term or category.
                                </p>
                            </div>
                        )}

                        {results.length > 0 && (
                            <div className="grid grid-cols-4 gap-2 sm:grid-cols-6 lg:grid-cols-8">
                                {results.map((entry) => (
                                    <button
                                        key={entry.key}
                                        type="button"
                                        title={entry.label}
                                        aria-label={entry.label}
                                        onClick={() => {
                                            onSelect(entry.key);
                                            onOpenChange(false);
                                        }}
                                        className="flex flex-col items-center gap-1.5 rounded-[10px] border border-transparent p-2.5 text-dim transition-colors hover:border-divider hover:bg-canvas hover:text-ink"
                                    >
                                        <entry.Icon size={20} />
                                        <span className="w-full truncate text-center text-[10px] leading-tight">
                                            {entry.label}
                                        </span>
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    );
}

/**
 * The one reusable icon field for admin forms — mirrors MediaPicker's shape
 * (label/value/onChange/error) so it drops into any existing form the same
 * way. Stores a plain icon key string, resolved back to a component via
 * `resolveIcon`/`Icon` wherever it's rendered.
 */
export function IconPicker({
    label,
    value,
    onChange,
    error,
}: {
    label: string;
    value: string | null;
    onChange: (key: string) => void;
    error?: string;
}) {
    const [open, setOpen] = useState(false);

    return (
        <div>
            {label && <p className="mb-2 text-sm font-medium text-ink">{label}</p>}
            <div className="flex items-center gap-3">
                <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-[10px] border border-divider bg-canvas text-ink">
                    <Icon name={value} size={20} />
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button type="button" variant="secondary" size="sm" onClick={() => setOpen(true)}>
                        {value ? 'Change' : 'Choose icon'}
                    </Button>
                    {value && (
                        <Button type="button" variant="ghost" size="sm" onClick={() => onChange('')}>
                            <X size={14} />
                            Remove
                        </Button>
                    )}
                </div>
            </div>
            {error && <p className="mt-1.5 text-xs text-red-500">{error}</p>}

            <PickerDialog open={open} onOpenChange={setOpen} onSelect={onChange} />
        </div>
    );
}
