import { usePage } from '@inertiajs/react';
import { CheckCircle2, X, XCircle } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

type Toast = { id: number; variant: 'success' | 'error'; message: string };

let nextId = 1;

/**
 * Turns the flash.success/flash.error props HandleInertiaRequests already
 * shares on every response into a visible confirmation — every
 * `->with('success', ...)`/`->with('error', ...)` redirect across the
 * whole app (already the established convention in every admin
 * controller) gets a toast automatically, with no per-form wiring
 * needed. Mounted once per layout; Laravel's session flash data is only
 * ever present for the one request right after it's set, so there's no
 * need to track "have we shown this one already" — it naturally can't
 * repeat.
 */
export function Toaster() {
    const { props } = usePage<{ flash?: { success?: string | null; error?: string | null } }>();
    const [toasts, setToasts] = useState<Toast[]>([]);
    const seen = useRef<{ success?: string | null; error?: string | null }>({});

    useEffect(() => {
        const { success, error } = props.flash ?? {};

        if (success && success !== seen.current.success) {
            setToasts((t) => [...t, { id: nextId++, variant: 'success', message: success }]);
        }
        if (error && error !== seen.current.error) {
            setToasts((t) => [...t, { id: nextId++, variant: 'error', message: error }]);
        }

        seen.current = { success, error };
    }, [props.flash]);

    function dismiss(id: number) {
        setToasts((t) => t.filter((toast) => toast.id !== id));
    }

    useEffect(() => {
        const timers = toasts.map((toast) => window.setTimeout(() => dismiss(toast.id), 4000));

        return () => timers.forEach(window.clearTimeout);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [toasts.length]);

    if (toasts.length === 0) return null;

    return (
        <div className="pointer-events-none fixed inset-x-0 bottom-4 z-[100] flex flex-col items-center gap-2 px-4 sm:inset-x-auto sm:right-4 sm:items-end">
            {toasts.map((toast) => (
                <div
                    key={toast.id}
                    role="status"
                    className={`pointer-events-auto flex w-full max-w-sm items-start gap-2.5 rounded-[12px] border bg-surface p-3.5 shadow-lg ${
                        toast.variant === 'success' ? 'border-emerald-500/30' : 'border-red-500/30'
                    }`}
                >
                    {toast.variant === 'success' ? (
                        <CheckCircle2 size={18} className="mt-0.5 shrink-0 text-emerald-500" />
                    ) : (
                        <XCircle size={18} className="mt-0.5 shrink-0 text-red-500" />
                    )}
                    <p className="flex-1 text-sm text-ink">{toast.message}</p>
                    <button
                        type="button"
                        onClick={() => dismiss(toast.id)}
                        aria-label="Dismiss"
                        className="shrink-0 text-dim hover:text-ink"
                    >
                        <X size={14} />
                    </button>
                </div>
            ))}
        </div>
    );
}
