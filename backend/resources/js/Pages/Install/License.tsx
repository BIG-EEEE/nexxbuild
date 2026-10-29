import { Head, Link, useForm } from '@inertiajs/react';
import { KeyRound, ShieldCheck } from 'lucide-react';
import { type FormEvent } from 'react';
import { InstallLayout } from '@/Layouts/InstallLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export default function InstallLicense({
    platformConfigured,
    alreadyVerified = false,
}: {
    platformConfigured: boolean;
    alreadyVerified?: boolean;
}) {
    const { data, setData, post, processing, errors } = useForm({
        license_key: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/install/license');
    }

    return (
        <InstallLayout
            step="license"
            title="Activate your license"
            description={
                alreadyVerified
                    ? 'Your license was verified — continue below, or re-enter a different key.'
                    : "A valid, active license is required before you can configure anything else — this is the first step and can't be skipped."
            }
        >
            <Head title="Install — License" />

            {alreadyVerified && (
                <div className="mb-5 flex items-center justify-between gap-3 rounded-[12px] border border-emerald-500/30 bg-emerald-500/10 px-4 py-3">
                    <p className="text-sm text-emerald-600 dark:text-emerald-400">
                        License verified — you can continue.
                    </p>
                    <Button asChild size="sm" variant="secondary">
                        <Link href="/install">Continue</Link>
                    </Button>
                </div>
            )}

            {!platformConfigured ? (
                <p className="rounded-[12px] border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-500">
                    The licensing server isn't configured for this deployment (
                    <code className="font-mono text-xs">LICENSE_PLATFORM_URL</code> is blank). Contact support
                    before continuing — activation can't succeed until this is set.
                </p>
            ) : (
                <form onSubmit={submit} className="flex flex-col gap-5">
                    <div className="flex items-start gap-3 rounded-[12px] border border-divider bg-canvas px-4 py-3">
                        <ShieldCheck size={18} className="mt-0.5 shrink-0 text-accent" />
                        <p className="text-sm leading-relaxed text-muted">
                            Your license key came with your purchase. Activating it here registers this domain
                            against KMD-Platform — the same key can be moved to a new domain later from{' '}
                            <span className="text-ink">Platform → License</span> if you deactivate it first.
                        </p>
                    </div>

                    <Field label="License key" htmlFor="license_key" error={errors.license_key}>
                        <div className="relative">
                            <KeyRound
                                size={15}
                                className="absolute left-3.5 top-1/2 -translate-y-1/2 text-dim"
                            />
                            <Input
                                id="license_key"
                                className={`${inputClasses} pl-9 font-mono`}
                                value={data.license_key}
                                onChange={(e) => setData('license_key', e.target.value)}
                                placeholder="XXXX-XXXX-XXXX-XXXX"
                                autoComplete="off"
                                autoFocus
                            />
                        </div>
                    </Field>

                    <div className="mt-2 flex justify-end">
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Activating…' : 'Activate & continue'}
                        </Button>
                    </div>
                </form>
            )}
        </InstallLayout>
    );
}
