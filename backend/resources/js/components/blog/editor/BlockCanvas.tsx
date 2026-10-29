import { ChevronDown, ChevronUp, Copy, Trash2 } from 'lucide-react';
import { BlockRenderer } from '@/components/blog/BlockRenderer';
import { AddBlockMenu } from '@/components/blog/editor/AddBlockMenu';
import { BLOCK_CATALOG_BY_TYPE } from '@/lib/blockCatalog';
import { type Block, type BlockType } from '@/types/blocks';

/**
 * The center pane — renders each block through the exact same
 * BlockRenderer the public article page uses (M13.1 §29: one rendering
 * tree, not two), with per-block reorder/duplicate/delete controls
 * layered on top. Up/down buttons instead of drag-and-drop (M13.1 §19 —
 * no DnD library dependency, and keyboard-operable by default).
 */
export function BlockCanvas({
    blocks,
    selectedId,
    onSelect,
    onMove,
    onDuplicate,
    onDelete,
    onAdd,
}: {
    blocks: Block[];
    selectedId: string | null;
    onSelect: (id: string) => void;
    onMove: (id: string, direction: 'up' | 'down') => void;
    onDuplicate: (id: string) => void;
    onDelete: (id: string) => void;
    onAdd: (type: BlockType) => void;
}) {
    if (blocks.length === 0) {
        return (
            <div className="flex flex-col items-center gap-4 rounded-[20px] border border-dashed border-divider py-20 text-center">
                <p className="text-sm text-muted">This article has no content yet.</p>
                <AddBlockMenu onAdd={onAdd} label="Add your first block" />
            </div>
        );
    }

    return (
        <div className="flex flex-col gap-3">
            {blocks.map((block, i) => {
                const entry = BLOCK_CATALOG_BY_TYPE[block.type];
                const selected = block.id === selectedId;

                return (
                    <div
                        key={block.id}
                        className={`group relative rounded-[16px] border p-4 transition-colors sm:p-5 ${
                            selected ? 'border-accent bg-accent/[0.03]' : 'border-divider hover:border-ink/20'
                        }`}
                    >
                        <button
                            type="button"
                            onClick={() => onSelect(block.id)}
                            className="mb-3 flex w-full items-center gap-2 text-left"
                            aria-pressed={selected}
                        >
                            <entry.icon size={14} className="shrink-0 text-dim" />
                            <span className="text-xs font-semibold uppercase tracking-wider text-dim">
                                {entry.label}
                            </span>
                        </button>

                        <div className="pointer-events-none text-[0.9375rem]">
                            <BlockRenderer blocks={[block]} />
                        </div>

                        <div className="mt-4 flex items-center gap-1 border-t border-divider pt-3">
                            <button
                                type="button"
                                onClick={() => onMove(block.id, 'up')}
                                disabled={i === 0}
                                className="flex h-9 w-9 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-ink disabled:opacity-30"
                                aria-label="Move block up"
                            >
                                <ChevronUp size={14} />
                            </button>
                            <button
                                type="button"
                                onClick={() => onMove(block.id, 'down')}
                                disabled={i === blocks.length - 1}
                                className="flex h-9 w-9 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-ink disabled:opacity-30"
                                aria-label="Move block down"
                            >
                                <ChevronDown size={14} />
                            </button>
                            <button
                                type="button"
                                onClick={() => onDuplicate(block.id)}
                                className="flex h-9 w-9 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-ink"
                                aria-label="Duplicate block"
                            >
                                <Copy size={14} />
                            </button>
                            <button
                                type="button"
                                onClick={() => onDelete(block.id)}
                                className="flex h-9 w-9 items-center justify-center rounded-[8px] text-dim hover:bg-surface hover:text-red-500"
                                aria-label="Delete block"
                            >
                                <Trash2 size={14} />
                            </button>
                            <button
                                type="button"
                                onClick={() => onSelect(block.id)}
                                className="ml-auto text-xs font-medium text-accent hover:underline"
                            >
                                Edit
                            </button>
                        </div>
                    </div>
                );
            })}

            <AddBlockMenu onAdd={onAdd} />
        </div>
    );
}
