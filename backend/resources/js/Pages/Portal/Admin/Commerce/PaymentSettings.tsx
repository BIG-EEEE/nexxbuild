import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Check, CheckCircle2, Copy, ExternalLink } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type ProviderSettings = {
    provider: string;
    label: string;
    region: string;
    enabled: boolean;
    test_mode: boolean;
    public_key: string | null;
    currency: string;
    hasSecretKey: boolean;
    hasWebhookSecret: boolean;
    webhookUrl: string;
};

const BRAND: Record<string, { fg: string; bg: string }> = {
    paystack: { fg: '#00C3F7', bg: '#011B33' },
    stripe: { fg: '#ffffff', bg: '#635BFF' },
};

const SETUP_GUIDE: Record<string, { steps: string[]; dashboardUrl: string; dashboardLabel: string }> = {
    paystack: {
        steps: [
            'Log in to your Paystack Dashboard.',
            'Go to Settings → API Keys & Webhooks.',
            'Copy the Public Key and Secret Key — use the Test keys while Test mode is on below.',
            'On the same page, add the webhook URL below under "Webhook URL" and save.',
        ],
        dashboardUrl: 'https://dashboard.paystack.com/#/settings/developer',
        dashboardLabel: 'Open Paystack dashboard',
    },
    stripe: {
        steps: [
            'Log in to the Stripe Dashboard.',
            'Go to Developers → API keys and copy the Publishable key and Secret key.',
            'Go to Developers → Webhooks → Add endpoint, and paste the webhook URL below.',
            'After creating the endpoint, copy its Signing secret into the field below.',
        ],
        dashboardUrl: 'https://dashboard.stripe.com/apikeys',
        dashboardLabel: 'Open Stripe dashboard',
    },
};

function ProviderWordmark({ provider, label }: { provider: string; label: string }) {
    const brand = BRAND[provider] ?? { fg: '#ffffff', bg: '#18181b' };

    return (
        <span
            className="flex h-10 items-center justify-center rounded-[10px] px-4 font-display text-sm font-bold tracking-tight"
            style={{ backgroundColor: brand.bg, color: brand.fg }}
        >
            {label}
        </span>
    );
}

function ProviderCard({ provider, active }: { provider: ProviderSettings; active: boolean }) {
    return (
        <div
            className={`neu flex flex-col gap-4 rounded-[16px] p-5 text-left transition-colors ${
                active ? 'border-2 border-accent' : ''
            }`}
        >
            <div className="flex items-center justify-between">
                <ProviderWordmark provider={provider.provider} label={provider.label} />
                {provider.enabled && (
                    <span className="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2.5 py-1 text-[11px] font-medium text-emerald-500">
                        <Check size={11} />
                        Active
                    </span>
                )}
            </div>
            <div>
                <p className="text-sm font-medium text-ink">{provider.region}</p>
                <p className="mt-0.5 text-xs text-dim">
                    {provider.hasSecretKey ? 'Configured' : 'Not configured yet'}
                </p>
            </div>
        </div>
    );
}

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
                aria-label="Copy webhook URL"
                className="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-dim transition-colors hover:bg-surface hover:text-ink"
            >
                {copied ? <Check size={13} className="text-emerald-500" /> : <Copy size={13} />}
            </button>
        </div>
    );
}

/**
 * Secret/webhook-secret fields are write-only by design (M11 §17) —
 * always blank on load; typing a new value replaces the stored one,
 * leaving it blank keeps whatever's already configured. Two providers
 * today — Paystack for Africa, Stripe for everywhere else — picked via
 * the card grid; only one may be the active checkout provider at a time.
 */
export default function PaymentSettings({ providers }: { providers: ProviderSettings[] }) {
    const activeProvider = providers.find((p) => p.enabled);
    const [selected, setSelected] = useState(activeProvider?.provider ?? providers[0].provider);
    const current = providers.find((p) => p.provider === selected) ?? providers[0];
    const guide = SETUP_GUIDE[current.provider];

    const { data, setData, put, processing, reset } = useForm({
        provider: current.provider,
        enabled: current.enabled,
        test_mode: current.test_mode,
        public_key: current.public_key ?? '',
        secret_key: '',
        webhook_secret: '',
        currency: current.currency,
    });

    function selectProvider(provider: ProviderSettings) {
        setSelected(provider.provider);
        reset();
        setData({
            provider: provider.provider,
            enabled: provider.enabled,
            test_mode: provider.test_mode,
            public_key: provider.public_key ?? '',
            secret_key: '',
            webhook_secret: '',
            currency: provider.currency,
        });
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        put('/portal/admin/commerce/payment-settings', { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/commerce"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Commerce
            </Link>
            <h1 className="mt-3 font-display text-2xl font-semibold tracking-tight">Payment settings</h1>
            <p className="mt-1 text-sm text-muted">
                Choose which provider handles checkout for each market, and configure its keys.
            </p>

            <div className="mt-6 grid gap-4 sm:grid-cols-2">
                {providers.map((provider) => (
                    <button
                        key={provider.provider}
                        type="button"
                        onClick={() => selectProvider(provider)}
                        className="text-left"
                    >
                        <ProviderCard provider={provider} active={selected === provider.provider} />
                    </button>
                ))}
            </div>

            <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_360px]">
                <form onSubmit={submit} className="neu flex h-fit flex-col gap-5 rounded-[16px] p-7">
                    <div className="flex items-center gap-2">
                        <ProviderWordmark provider={current.provider} label={current.label} />
                        <p className="text-sm text-muted">{current.region}</p>
                    </div>

                    <div className="flex flex-col gap-3">
                        <label className="flex items-center gap-2 text-sm text-ink">
                            <input
                                type="checkbox"
                                checked={data.enabled}
                                onChange={(e) => setData('enabled', e.target.checked)}
                            />
                            Active — checkout uses {current.label} for customers
                        </label>
                        <label className="flex items-center gap-2 text-sm text-ink">
                            <input
                                type="checkbox"
                                checked={data.test_mode}
                                onChange={(e) => setData('test_mode', e.target.checked)}
                            />
                            Test mode — use {current.label} test keys
                        </label>
                    </div>

                    <Field label="Public key" htmlFor="public_key">
                        <Input
                            id="public_key"
                            className={inputClasses}
                            value={data.public_key}
                            onChange={(e) => setData('public_key', e.target.value)}
                            placeholder="pk_test_…"
                        />
                    </Field>

                    <Field label="Secret key" htmlFor="secret_key">
                        <Input
                            id="secret_key"
                            type="password"
                            autoComplete="off"
                            className={inputClasses}
                            value={data.secret_key}
                            onChange={(e) => setData('secret_key', e.target.value)}
                            placeholder={
                                current.hasSecretKey ? '•••••••••••• (leave blank to keep)' : 'sk_test_…'
                            }
                        />
                        {current.hasSecretKey && (
                            <p className="mt-1.5 flex items-center gap-1.5 text-xs text-emerald-500">
                                <CheckCircle2 size={13} />A secret key is configured
                            </p>
                        )}
                    </Field>

                    {current.provider === 'stripe' && (
                        <Field label="Webhook signing secret" htmlFor="webhook_secret">
                            <Input
                                id="webhook_secret"
                                type="password"
                                autoComplete="off"
                                className={inputClasses}
                                value={data.webhook_secret}
                                onChange={(e) => setData('webhook_secret', e.target.value)}
                                placeholder={
                                    current.hasWebhookSecret
                                        ? '•••••••••••• (leave blank to keep)'
                                        : 'whsec_…'
                                }
                            />
                            {current.hasWebhookSecret && (
                                <p className="mt-1.5 flex items-center gap-1.5 text-xs text-emerald-500">
                                    <CheckCircle2 size={13} />A webhook secret is configured
                                </p>
                            )}
                        </Field>
                    )}

                    <Field label="Currency" htmlFor="currency">
                        <select
                            id="currency"
                            className={inputClasses}
                            value={data.currency}
                            onChange={(e) => setData('currency', e.target.value)}
                        >
                            {['GHS', 'USD', 'EUR', 'GBP'].map((currency) => (
                                <option key={currency} value={currency}>
                                    {currency}
                                </option>
                            ))}
                        </select>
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
                            Getting your {current.label} keys
                        </p>
                        <ol className="mt-3 flex flex-col gap-3">
                            {guide.steps.map((step, i) => (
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
                        href={guide.dashboardUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex items-center gap-1.5 text-sm font-medium text-accent hover:underline"
                    >
                        {guide.dashboardLabel}
                        <ExternalLink size={13} />
                    </a>

                    <div className="border-t border-divider pt-5">
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">Webhook URL</p>
                        <p className="mt-1.5 text-xs text-dim">
                            Paste this into {current.label}&apos;s webhook settings so payments confirm
                            automatically.
                        </p>
                        <div className="mt-2">
                            <CopyableUrl value={current.webhookUrl} />
                        </div>
                    </div>
                </div>
            </div>
        </PortalLayout>
    );
}
