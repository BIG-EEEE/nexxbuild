import { Link, router } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, ShieldCheck, TriangleAlert, XCircle } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';

type Check = {
    key: string;
    label: string;
    status: 'pass' | 'warning' | 'fail';
    message: string;
};

const STATUS_ICON = {
    pass: <CheckCircle2 size={16} className="text-emerald-500" />,
    warning: <TriangleAlert size={16} className="text-amber-500" />,
    fail: <XCircle size={16} className="text-red-500" />,
};

export default function PlatformReadiness({
    checklist,
    isReady,
    isActivated,
    activatedAt,
    activatedBy,
}: {
    checklist: Check[];
    isReady: boolean;
    isActivated: boolean;
    activatedAt: string | null;
    activatedBy: string | null;
}) {
    function activate() {
        if (
            confirm(
                "Mark this deployment as activated? This is a record only — it doesn't restrict anything.",
            )
        ) {
            router.post('/portal/admin/platform/activate', {}, { preserveScroll: true });
        }
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/platform"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Platform
            </Link>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">Readiness</h1>
                    <p className="mt-1 text-sm text-muted">
                        What should be configured before this deployment goes live.
                    </p>
                </div>

                {isActivated ? (
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/10 px-3 py-1.5 text-sm font-medium text-emerald-700 dark:text-emerald-300">
                        <ShieldCheck size={15} />
                        Activated{activatedBy && ` by ${activatedBy}`}
                        {activatedAt && ` · ${new Date(activatedAt).toLocaleDateString()}`}
                    </span>
                ) : (
                    <Button
                        onClick={activate}
                        disabled={!isReady}
                        title={!isReady ? 'Resolve failing checks first' : undefined}
                    >
                        Mark as activated
                    </Button>
                )}
            </div>

            <div className="neu mt-8 flex flex-col divide-y divide-divider rounded-[16px]">
                {checklist.map((check) => (
                    <div key={check.key} className="flex items-start gap-3 p-5">
                        <span className="mt-0.5 shrink-0">{STATUS_ICON[check.status]}</span>
                        <div className="min-w-0">
                            <p className="text-sm font-medium text-ink">{check.label}</p>
                            <p className="mt-0.5 text-sm text-muted">{check.message}</p>
                        </div>
                    </div>
                ))}
            </div>
        </PortalLayout>
    );
}
