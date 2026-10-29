import { Head, Link } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, XCircle } from 'lucide-react';
import { InstallLayout } from '@/Layouts/InstallLayout';
import { Button } from '@/components/ui/button';

type Requirement = {
    key: string;
    label: string;
    status: 'pass' | 'warning' | 'fail';
    message: string;
};

const STATUS_ICON = { pass: CheckCircle2, warning: AlertTriangle, fail: XCircle } as const;
const STATUS_CLASSES = {
    pass: 'text-emerald-600 dark:text-emerald-400',
    warning: 'text-amber-600 dark:text-amber-400',
    fail: 'text-red-600 dark:text-red-400',
} as const;

export default function Welcome({
    appVersion,
    requirements,
    requirementsPassed,
}: {
    appVersion: string;
    requirements: Requirement[];
    requirementsPassed: boolean;
}) {
    return (
        <InstallLayout
            step="welcome"
            title="Let's get your platform ready"
            description={`Kwesi Moore Digital Agency Platform · v${appVersion}`}
            backHref="/install/license"
        >
            <Head title="Install — Welcome" />

            <p className="text-sm leading-relaxed text-muted">
                This installer will walk you through connecting a database, configuring your application, and
                creating your first Super Admin account. Nothing here touches your data until you confirm each
                step.
            </p>

            <div className="mt-7">
                <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                    Environment requirements
                </p>
                <ul className="mt-3 flex flex-col divide-y divide-divider rounded-[14px] border border-divider">
                    {requirements.map((req) => {
                        const Icon = STATUS_ICON[req.status];

                        return (
                            <li key={req.key} className="flex items-start gap-3 p-3.5">
                                <Icon size={16} className={`mt-0.5 shrink-0 ${STATUS_CLASSES[req.status]}`} />
                                <div className="min-w-0">
                                    <p className="text-sm font-medium text-ink">{req.label}</p>
                                    <p className="mt-0.5 text-xs text-dim">{req.message}</p>
                                </div>
                            </li>
                        );
                    })}
                </ul>
            </div>

            <div className="mt-7 flex justify-end">
                {requirementsPassed ? (
                    <Button asChild>
                        <Link href="/install/database">Continue</Link>
                    </Button>
                ) : (
                    <Button disabled title="Resolve the failed requirements above first">
                        Continue
                    </Button>
                )}
            </div>
        </InstallLayout>
    );
}
