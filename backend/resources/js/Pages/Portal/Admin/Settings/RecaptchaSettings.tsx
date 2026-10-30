import { Link, useForm } from '@inertiajs/react';
import { Check, CheckCircle2, ArrowLeft, ExternalLink } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { PasswordInput } from '@/components/ui/password-input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export default function RecaptchaSettings({
    enabled,
    mode,
    site_key,
    hasSecretKey,
    score_threshold,
    isConfigured,
}: {
    enabled: boolean;
    mode: 'v2' | 'v3';
    site_key: string | null;
    hasSecretKey: boolean;
    score_threshold: number;
    isConfigured: boolean;
}) {
    const { data, setData, put, processing } = useForm({
        enabled,
        mode,
        site_key: site_key ?? '',
        secret_key: '',
        score_threshold,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        put('/portal/admin/settings/recaptcha', { preserveScroll: true });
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
            <h1 className="mt-3 font-display text-2xl font-semibold tracking-tight">reCAPTCHA</h1>
            <p className="mt-1 text-sm text-muted">
                Applied to the contact form only — verification always happens server-side, a client-side
                success flag is never trusted.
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
                            Enable reCAPTCHA
                        </label>
                        {isConfigured && (
                            <span className="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2.5 py-1 text-[11px] font-medium text-emerald-500">
                                <Check size={11} />
                                Configured
                            </span>
                        )}
                    </div>

                    <Field label="Version" htmlFor="mode">
                        <select
                            id="mode"
                            className={inputClasses}
                            value={data.mode}
                            onChange={(e) => setData('mode', e.target.value as 'v2' | 'v3')}
                        >
                            <option value="v3">v3 — invisible, score-based</option>
                            <option value="v2">v2 — "I'm not a robot" checkbox</option>
                        </select>
                    </Field>

                    {data.mode === 'v3' && (
                        <Field label="Score threshold" htmlFor="score_threshold">
                            <Input
                                id="score_threshold"
                                type="number"
                                min={0}
                                max={1}
                                step={0.1}
                                className={inputClasses}
                                value={data.score_threshold}
                                onChange={(e) => setData('score_threshold', Number(e.target.value))}
                            />
                            <p className="mt-1.5 text-xs text-dim">
                                0 = allow everything, 1 = strictest. Google recommends 0.5 as a starting
                                point.
                            </p>
                        </Field>
                    )}

                    <Field label="Site key" htmlFor="site_key">
                        <Input
                            id="site_key"
                            className={inputClasses}
                            value={data.site_key}
                            onChange={(e) => setData('site_key', e.target.value)}
                            placeholder="6Lc…"
                        />
                    </Field>

                    <Field label="Secret key" htmlFor="secret_key">
                        <PasswordInput
                            id="secret_key"
                            autoComplete="off"
                            className={inputClasses}
                            value={data.secret_key}
                            onChange={(e) => setData('secret_key', e.target.value)}
                            placeholder={hasSecretKey ? '•••••••••••• (leave blank to keep)' : '6Lc…'}
                        />
                        {hasSecretKey && (
                            <p className="mt-1.5 flex items-center gap-1.5 text-xs text-emerald-500">
                                <CheckCircle2 size={13} />A secret key is configured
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
                                'Open the Google reCAPTCHA admin console.',
                                'Register a new site, choosing v3 (or v2 checkbox) to match the version above.',
                                'Add this site’s domain(s) to the allowed list.',
                                'Copy the Site key and Secret key into the fields on the left.',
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
                        href="https://www.google.com/recaptcha/admin"
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-1.5 text-sm font-medium text-accent hover:underline"
                    >
                        Open reCAPTCHA admin console
                        <ExternalLink size={13} />
                    </a>
                </div>
            </div>
        </PortalLayout>
    );
}
