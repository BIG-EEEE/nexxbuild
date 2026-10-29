import { Head, Link } from '@inertiajs/react';
import { CheckCircle2, ExternalLink } from 'lucide-react';
import { InstallLayout } from '@/Layouts/InstallLayout';
import { Button } from '@/components/ui/button';

export default function InstallComplete({ docsUrl }: { docsUrl: string | null }) {
    return (
        <InstallLayout step="complete" title="Installation complete">
            <Head title="Install — Complete" />

            <div className="flex flex-col items-center text-center">
                <div className="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-500/10">
                    <CheckCircle2 size={28} className="text-emerald-600 dark:text-emerald-400" />
                </div>
                <p className="mt-5 text-sm leading-relaxed text-muted">
                    Your platform is installed and you&apos;re already signed in as the Super Admin. Next,
                    walk through the readiness checklist to confirm everything is genuinely ready to go live,
                    then finish configuring branding, contact details, and everything else from Settings.
                </p>
            </div>

            <div className="mt-8 flex flex-col gap-2.5">
                <Button asChild>
                    <Link href="/portal/admin/platform/readiness">Review readiness checklist</Link>
                </Button>
                <Button asChild variant="secondary">
                    <Link href="/portal">Go to portal</Link>
                </Button>
                <Button asChild variant="secondary">
                    <Link href="/">Visit website</Link>
                </Button>
                <Button asChild variant="secondary">
                    <Link href="/status">Open system status</Link>
                </Button>
                {docsUrl && (
                    <Button asChild variant="secondary">
                        <a href={docsUrl} target="_blank" rel="noopener noreferrer">
                            Documentation
                            <ExternalLink size={14} />
                        </a>
                    </Button>
                )}
            </div>
        </InstallLayout>
    );
}
