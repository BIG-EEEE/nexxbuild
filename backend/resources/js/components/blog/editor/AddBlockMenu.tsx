import { Plus } from 'lucide-react';
import { useState } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { BLOCK_CATALOG, BLOCK_GROUPS } from '@/lib/blockCatalog';
import { type BlockType } from '@/types/blocks';

/**
 * The categorized "+ Add block" picker (M13.1 §19) — grouped exactly per
 * the reference layout (CONTENT / MEDIA / LAYOUT / CONVERSION / CONTENT
 * DISCOVERY), rendered in KMD's own surfaces rather than the mockup's
 * purple styling.
 */
export function AddBlockMenu({
    onAdd,
    label = 'Add block',
}: {
    onAdd: (type: BlockType) => void;
    label?: string;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button type="button" variant="secondary" size="sm">
                    <Plus size={14} />
                    {label}
                </Button>
            </DialogTrigger>
            <DialogContent size="lg">
                <DialogHeader>
                    <DialogTitle>Add a block</DialogTitle>
                    <DialogDescription>Choose a block type to insert.</DialogDescription>
                </DialogHeader>

                <div className="flex flex-col gap-6">
                    {BLOCK_GROUPS.map((group) => {
                        const entries = BLOCK_CATALOG.filter((entry) => entry.group === group);
                        if (entries.length === 0) return null;

                        return (
                            <div key={group}>
                                <p className="mb-2.5 text-xs font-semibold uppercase tracking-wider text-dim">
                                    {group}
                                </p>
                                <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                                    {entries.map((entry) => (
                                        <button
                                            key={entry.type}
                                            type="button"
                                            onClick={() => {
                                                onAdd(entry.type);
                                                setOpen(false);
                                            }}
                                            className="neu-subtle flex items-start gap-2.5 rounded-[12px] p-3 text-left transition-colors hover:bg-canvas/60"
                                        >
                                            <entry.icon size={16} className="mt-0.5 shrink-0 text-accent" />
                                            <span>
                                                <span className="block text-sm font-medium text-ink">
                                                    {entry.label}
                                                </span>
                                                <span className="block text-xs text-dim">
                                                    {entry.description}
                                                </span>
                                            </span>
                                        </button>
                                    ))}
                                </div>
                            </div>
                        );
                    })}
                </div>
            </DialogContent>
        </Dialog>
    );
}
