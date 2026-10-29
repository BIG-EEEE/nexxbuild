import { type PropsWithChildren } from 'react';

export function Field({
    label,
    htmlFor,
    error,
    children,
}: PropsWithChildren<{ label: string; htmlFor: string; error?: string }>) {
    return (
        <div className="flex flex-col gap-1.5">
            <label htmlFor={htmlFor} className="text-sm font-medium text-ink">
                {label}
            </label>
            {children}
            {error && <p className="text-sm text-red-500">{error}</p>}
        </div>
    );
}
