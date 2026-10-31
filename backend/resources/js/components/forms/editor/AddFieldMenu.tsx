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
import { FORM_FIELD_CATALOG, FORM_FIELD_GROUPS } from '@/lib/formFieldCatalog';
import { type FormFieldType } from '@/types/forms';

export function AddFieldMenu({ onAdd }: { onAdd: (type: FormFieldType) => void }) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button type="button" variant="secondary" size="sm">
                    <Plus size={14} />
                    Add field
                </Button>
            </DialogTrigger>
            <DialogContent size="lg">
                <DialogHeader>
                    <DialogTitle>Add a field</DialogTitle>
                    <DialogDescription>Choose a field type to insert.</DialogDescription>
                </DialogHeader>

                <div className="flex flex-col gap-6">
                    {FORM_FIELD_GROUPS.map((group) => {
                        const entries = FORM_FIELD_CATALOG.filter((entry) => entry.group === group);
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
                                            className="neu-subtle flex items-center gap-2.5 rounded-[12px] p-3 text-left transition-colors hover:bg-canvas/60"
                                        >
                                            <entry.icon size={16} className="shrink-0 text-accent" />
                                            <span className="text-sm font-medium text-ink">
                                                {entry.label}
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
