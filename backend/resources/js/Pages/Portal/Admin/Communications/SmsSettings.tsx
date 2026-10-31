import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Check, CheckCircle2, Send } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type AuthMethod = 'bearer' | 'header' | 'basic' | 'query';

export default function SmsSettings({
    enabled,
    provider_name,
    api_endpoint,
    http_method,
    auth_method,
    auth_header_name,
    auth_query_param,
    hasApiKey,
    hasApiSecret,
    sender_id,
    to_param,
    message_param,
    sender_param,
    isConfigured,
}: {
    enabled: boolean;
    provider_name: string | null;
    api_endpoint: string | null;
    http_method: 'GET' | 'POST';
    auth_method: AuthMethod;
    auth_header_name: string | null;
    auth_query_param: string | null;
    hasApiKey: boolean;
    hasApiSecret: boolean;
    sender_id: string | null;
    to_param: string;
    message_param: string;
    sender_param: string | null;
    extra_params: Record<string, string>;
    isConfigured: boolean;
}) {
    const { data, setData, put, processing, errors } = useForm({
        enabled,
        provider_name: provider_name ?? '',
        api_endpoint: api_endpoint ?? '',
        http_method,
        auth_method,
        auth_header_name: auth_header_name ?? '',
        auth_query_param: auth_query_param ?? '',
        api_key: '',
        api_secret: '',
        sender_id: sender_id ?? '',
        to_param,
        message_param,
        sender_param: sender_param ?? '',
    });

    const [testTo, setTestTo] = useState('');
    const testForm = useForm({ to: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        put('/portal/admin/communications/sms/settings', { preserveScroll: true });
    }

    function sendTest(e: FormEvent) {
        e.preventDefault();
        testForm.transform((d) => ({ ...d, to: testTo }));
        testForm.post('/portal/admin/communications/sms/test', { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/admin/communications"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                Communications
            </Link>
            <h1 className="mt-3 font-display text-2xl font-semibold tracking-tight">SMS settings</h1>
            <p className="mt-1 text-sm text-muted">
                Point this at any HTTP-based SMS gateway you already have an account with — nothing here is
                tied to one specific provider.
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
                            Enable SMS sending
                        </label>
                        {isConfigured && (
                            <span className="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2.5 py-1 text-[11px] font-medium text-emerald-500">
                                <Check size={11} />
                                Configured
                            </span>
                        )}
                    </div>

                    <Field label="Provider name (optional)" htmlFor="provider_name">
                        <Input
                            id="provider_name"
                            className={inputClasses}
                            value={data.provider_name}
                            onChange={(e) => setData('provider_name', e.target.value)}
                            placeholder="e.g. Africa's Talking, Termii, Twilio"
                        />
                    </Field>

                    <Field label="API endpoint" htmlFor="api_endpoint" error={errors.api_endpoint}>
                        <Input
                            id="api_endpoint"
                            className={inputClasses}
                            value={data.api_endpoint}
                            onChange={(e) => setData('api_endpoint', e.target.value)}
                            placeholder="https://api.your-provider.com/v1/sms/send"
                        />
                    </Field>

                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field label="HTTP method" htmlFor="http_method">
                            <select
                                id="http_method"
                                className={inputClasses}
                                value={data.http_method}
                                onChange={(e) => setData('http_method', e.target.value as 'GET' | 'POST')}
                            >
                                <option value="POST">POST</option>
                                <option value="GET">GET</option>
                            </select>
                        </Field>
                        <Field label="Authentication" htmlFor="auth_method">
                            <select
                                id="auth_method"
                                className={inputClasses}
                                value={data.auth_method}
                                onChange={(e) => setData('auth_method', e.target.value as AuthMethod)}
                            >
                                <option value="bearer">Bearer token</option>
                                <option value="header">Custom header</option>
                                <option value="basic">HTTP Basic (key + secret)</option>
                                <option value="query">Query parameter</option>
                            </select>
                        </Field>
                    </div>

                    {data.auth_method === 'header' && (
                        <Field label="Header name" htmlFor="auth_header_name" error={errors.auth_header_name}>
                            <Input
                                id="auth_header_name"
                                className={inputClasses}
                                value={data.auth_header_name}
                                onChange={(e) => setData('auth_header_name', e.target.value)}
                                placeholder="X-API-Key"
                            />
                        </Field>
                    )}
                    {data.auth_method === 'query' && (
                        <Field
                            label="Query parameter name"
                            htmlFor="auth_query_param"
                            error={errors.auth_query_param}
                        >
                            <Input
                                id="auth_query_param"
                                className={inputClasses}
                                value={data.auth_query_param}
                                onChange={(e) => setData('auth_query_param', e.target.value)}
                                placeholder="apikey"
                            />
                        </Field>
                    )}

                    <Field label="API key" htmlFor="api_key">
                        <Input
                            id="api_key"
                            type="password"
                            autoComplete="off"
                            className={inputClasses}
                            value={data.api_key}
                            onChange={(e) => setData('api_key', e.target.value)}
                            placeholder={
                                hasApiKey ? '•••••••••••• (leave blank to keep)' : 'Your provider API key'
                            }
                        />
                        {hasApiKey && (
                            <p className="mt-1.5 flex items-center gap-1.5 text-xs text-emerald-500">
                                <CheckCircle2 size={13} />
                                An API key is configured
                            </p>
                        )}
                    </Field>

                    {data.auth_method === 'basic' && (
                        <Field label="API secret" htmlFor="api_secret">
                            <Input
                                id="api_secret"
                                type="password"
                                autoComplete="off"
                                className={inputClasses}
                                value={data.api_secret}
                                onChange={(e) => setData('api_secret', e.target.value)}
                                placeholder={
                                    hasApiSecret
                                        ? '•••••••••••• (leave blank to keep)'
                                        : 'Used as the Basic auth password'
                                }
                            />
                            {hasApiSecret && (
                                <p className="mt-1.5 flex items-center gap-1.5 text-xs text-emerald-500">
                                    <CheckCircle2 size={13} />
                                    An API secret is configured
                                </p>
                            )}
                        </Field>
                    )}

                    <Field label="Sender ID (optional)" htmlFor="sender_id">
                        <Input
                            id="sender_id"
                            className={inputClasses}
                            value={data.sender_id}
                            onChange={(e) => setData('sender_id', e.target.value)}
                            placeholder="e.g. your brand name, if your provider supports it"
                        />
                    </Field>

                    <details className="rounded-[12px] border border-divider p-4">
                        <summary className="cursor-pointer text-sm font-medium text-ink">
                            Advanced — request field names
                        </summary>
                        <p className="mt-2 text-xs text-dim">
                            Most providers use different field names for the recipient/message. Adjust these
                            only if your provider&apos;s documentation calls for it.
                        </p>
                        <div className="mt-4 grid gap-4 sm:grid-cols-3">
                            <Field label="Recipient field" htmlFor="to_param">
                                <Input
                                    id="to_param"
                                    className={inputClasses}
                                    value={data.to_param}
                                    onChange={(e) => setData('to_param', e.target.value)}
                                />
                            </Field>
                            <Field label="Message field" htmlFor="message_param">
                                <Input
                                    id="message_param"
                                    className={inputClasses}
                                    value={data.message_param}
                                    onChange={(e) => setData('message_param', e.target.value)}
                                />
                            </Field>
                            <Field label="Sender field (optional)" htmlFor="sender_param">
                                <Input
                                    id="sender_param"
                                    className={inputClasses}
                                    value={data.sender_param}
                                    onChange={(e) => setData('sender_param', e.target.value)}
                                />
                            </Field>
                        </div>
                    </details>

                    <div className="flex justify-end">
                        <Button type="submit" disabled={processing}>
                            Save
                        </Button>
                    </div>
                </form>

                <div className="neu flex h-fit flex-col gap-5 rounded-[16px] p-6">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                            Send a test message
                        </p>
                        <p className="mt-1.5 text-xs text-dim">
                            Save your settings first, then confirm delivery actually works.
                        </p>
                    </div>
                    <form onSubmit={sendTest} className="flex flex-col gap-3">
                        <Input
                            type="tel"
                            className={inputClasses}
                            placeholder="+233 5X XXX XXXX"
                            value={testTo}
                            onChange={(e) => setTestTo(e.target.value)}
                        />
                        <Button type="submit" variant="secondary" disabled={testForm.processing || !testTo}>
                            <Send size={14} />
                            Send test
                        </Button>
                    </form>
                </div>
            </div>
        </PortalLayout>
    );
}
