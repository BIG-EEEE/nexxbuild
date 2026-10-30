import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Check, CheckCircle2, Copy, ExternalLink } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { PasswordInput } from '@/components/ui/password-input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

function CopyableUrl({ value }: { value: string }) {
    const [copied, setCopied] = useState(false);

    async function copy() {
        await navigator.clipboard.writeText(value);
        setCopied(true);
        setTimeout(() => setCopied(false), 1500);
    }

    return (
        <div className="flex items-center gap-2 rounded-[10px] border border-divider bg-canvas px-3 py-2">
            <code className="min-w-0 flex-1 truncate text-xs text-ink">{value}</code>
            <button
                type="button"
                onClick={copy}
                aria-label="Copy callback URL"
                className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-dim transition-colors hover:bg-surface hover:text-ink"
            >
                {copied ? <Check size={13} className="text-emerald-500" /> : <Copy size={13} />}
            </button>
        </div>
    );
}

export default function GoogleAuthSettings({
    enabled,
    client_id,
    hasClientSecret,
    callbackUrl,
    isConfigured,
}: {
    enabled: boolean;
    client_id: string | null;
    hasClientSecret: boolean;
    callbackUrl: string;
    isConfigured: boolean;
}) {
    const { data, setData, put, processing } = useForm({
        enabled,
        client_id: client_id ?? '',
        client_secret: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        put('/portal/admin/settings/google-auth', { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/settings"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Settings
            </Link>
            <h1 className="mt-3 font-display text-2xl font-semibold tracking-tight">Google sign-in</h1>
            <p className="mt-1 text-sm text-muted">
                Let staff and clients sign in with their Google account instead of a password. Google sign-in
                only works for accounts that already exist — it never creates new ones.
            </p>

            <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_360px]">
                <form onSubmit={submit} className="neu flex h-fit flex-col gap-5 rounded-[16px] p-7">
                    <div className="flex items-center justify-between">
                        <label className="flex items-center gap-2 text-sm text-ink">
                            <input
                                type="checkbox"
                                checked={data.enabled}
                                onChange={(e) => setData('enabled', e.target.checked)}
                            />
                            Enable Google sign-in
                        </label>
                        {isConfigured && (
                            <span className="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2.5 py-1 text-[11px] font-medium text-emerald-500">
                                <Check size={11} />
                                Configured
                            </span>
                        )}
                    </div>

                    <Field label="Client ID" htmlFor="client_id">
                        <Input
                            id="client_id"
                            className={inputClasses}
                            value={data.client_id}
                            onChange={(e) => setData('client_id', e.target.value)}
                            placeholder="xxxxxxxxxx.apps.googleusercontent.com"
                        />
                    </Field>

                    <Field label="Client secret" htmlFor="client_secret">
                        <PasswordInput
                            id="client_secret"
                            autoComplete="off"
                            className={inputClasses}
                            value={data.client_secret}
                            onChange={(e) => setData('client_secret', e.target.value)}
                            placeholder={hasClientSecret ? '•••••••••••• (leave blank to keep)' : 'GOCSPX-…'}
                        />
                        {hasClientSecret && (
                            <p className="mt-1.5 flex items-center gap-1.5 text-xs text-emerald-500">
                                <CheckCircle2 size={13} />A client secret is configured
                            </p>
                        )}
                    </Field>

                    <div className="flex justify-end">
                        <Button type="submit" disabled={processing}>
                            Save
                        </Button>
                    </div>
                </form>

                <div className="neu flex h-fit flex-col gap-5 rounded-[16px] p-6">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Setting this up
                        </p>
                        <ol className="mt-3 flex flex-col gap-3">
                            {[
                                'Open Google Cloud Console → APIs & Services → Credentials.',
                                'Create an OAuth client ID of type "Web application".',
                                'Add the callback URL below under "Authorized redirect URIs".',
                                'Copy the Client ID and Client secret into the fields on the left.',
                            ].map((step, i) => (
                                <li key={step} className="flex gap-3 text-sm text-muted">
                                    <span className="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-accent/10 text-[11px] font-semibold text-accent">
                                        {i + 1}
                                    </span>
                                    <span className="leading-relaxed">{step}</span>
                                </li>
                            ))}
                        </ol>
                    </div>

                    <a
                        href="https://console.cloud.google.com/apis/credentials"
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-1.5 text-sm font-medium text-accent hover:underline"
                    >
                        Open Google Cloud Console
                        <ExternalLink size={13} />
                    </a>

                    <div className="border-t border-divider pt-5">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Authorized redirect URI
                        </p>
                        <div className="mt-2">
                            <CopyableUrl value={callbackUrl} />
                        </div>
                    </div>
                </div>
            </div>
        </PortalLayout>
    );
}
