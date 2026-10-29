import { Bold, Italic, Link2, Unlink } from 'lucide-react';
import { useEffect, useRef } from 'react';

/**
 * The one rich-text control the block editor needs (M13.1 §7/§22) — a
 * fixed bold/italic/link toolbar over a contentEditable region, not a
 * TipTap/Slate/Lexical dependency. It only needs to *produce* HTML;
 * BlockSanitizer is the actual trust boundary on save, so this doesn't
 * need to be a rigorous editor, just a usable one.
 *
 * Deliberately uncontrolled after mount: re-applying `value` via
 * dangerouslySetInnerHTML on every keystroke's re-render resets the
 * browser's caret to the start of the field (a fresh innerHTML parse has
 * no selection), which silently reverses typed text one character at a
 * time. The DOM owns the content; `onChange` only ever reports it upward.
 * Callers must `key` this component by the block's id so switching to a
 * different block of the same type remounts it with that block's value.
 */
export function RichTextInput({
    value,
    onChange,
    placeholder,
    id,
}: {
    value: string;
    onChange: (html: string) => void;
    placeholder?: string;
    id?: string;
}) {
    const ref = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (ref.current) ref.current.innerHTML = value;
        // Intentionally mount-only — see the component doc comment above.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    function withFocus(fn: () => void) {
        ref.current?.focus();
        fn();
        onChange(ref.current?.innerHTML ?? '');
    }

    function toggleLink() {
        withFocus(() => {
            const selection = window.getSelection();
            const alreadyLinked = selection && document.queryCommandState('createLink');
            if (alreadyLinked) {
                document.execCommand('unlink');
                return;
            }
            const url = window.prompt('Link URL (https://…)');
            if (url) document.execCommand('createLink', false, url);
        });
    }

    return (
        <div className="overflow-hidden rounded-[12px] border border-divider bg-canvas">
            <div className="flex items-center gap-1 border-b border-divider px-2 py-1.5">
                <button
                    type="button"
                    onClick={() => withFocus(() => document.execCommand('bold'))}
                    className="flex h-9 w-9 items-center justify-center rounded-[8px] text-muted hover:bg-surface hover:text-ink"
                    aria-label="Bold"
                >
                    <Bold size={14} />
                </button>
                <button
                    type="button"
                    onClick={() => withFocus(() => document.execCommand('italic'))}
                    className="flex h-9 w-9 items-center justify-center rounded-[8px] text-muted hover:bg-surface hover:text-ink"
                    aria-label="Italic"
                >
                    <Italic size={14} />
                </button>
                <button
                    type="button"
                    onClick={toggleLink}
                    className="flex h-9 w-9 items-center justify-center rounded-[8px] text-muted hover:bg-surface hover:text-ink"
                    aria-label="Add or remove link"
                >
                    <Link2 size={14} />
                </button>
                <button
                    type="button"
                    onClick={() => withFocus(() => document.execCommand('unlink'))}
                    className="flex h-9 w-9 items-center justify-center rounded-[8px] text-muted hover:bg-surface hover:text-ink"
                    aria-label="Remove link"
                >
                    <Unlink size={14} />
                </button>
            </div>
            <div
                id={id}
                ref={ref}
                role="textbox"
                aria-multiline="true"
                contentEditable
                suppressContentEditableWarning
                onInput={() => onChange(ref.current?.innerHTML ?? '')}
                onBlur={() => onChange(ref.current?.innerHTML ?? '')}
                data-placeholder={placeholder}
                className="min-h-[6rem] px-3.5 py-2.5 text-sm leading-relaxed text-ink outline-none empty:before:text-dim empty:before:content-[attr(data-placeholder)]"
            />
        </div>
    );
}
