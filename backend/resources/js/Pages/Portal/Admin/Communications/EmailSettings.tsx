import { Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, Send, XCircle } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { PasswordInput } from '@/components/ui/password-input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type Settings = {
    driver: string;
    host: string | null;
    port: number | null;
    username: string | null;
    encryption: string | null;
    from_address: string | null;
    from_name: string | null;
    reply_to: string | null;
    enabled: boolean;
    hasPassword: boolean;
    isConfigured: boolean;
};

/**
 * Password is write-only by design (M12 §6) — always blank on load;
 * typing a new value replaces the stored one, leaving it blank keeps
 * whatever's already configured. Until `enabled` is on, the app keeps
 * using whatever `.env` already has.
 */
export default function EmailSettings({ settings }: { settings: Settings }) {
    const { props } = usePage<{ flash?: { success?: string; error?: string } }>();
    const [testEmail, setTestEmail] = useState('');

    const { data, setData, put, processing } = useForm({
        driver: settings.driver,
        host: settings.host ?? '',
        port: settings.port ?? '',
        username: settings.username ?? '',
        password: '',
        encryption: settings.encryption ?? '',
        from_address: settings.from_address ?? '',
        from_name: settings.from_name ?? '',
        reply_to: settings.reply_to ?? '',
        enabled: settings.enabled,
    });

    const testForm = useForm({ to: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        put('/portal/admin/communications/email/settings', { preserveScroll: true });
    }

    function sendTest(e: FormEvent) {
        e.preventDefault();
        testForm.transform((data) => ({ ...data, to: testEmail }));
        testForm.post('/portal/admin/communications/email/test', { preserveScroll: true });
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
            <div className="mt-3 flex flex-wrap items-center gap-3">
                <h1 className="font-display text-2xl font-semibold tracking-tight">Email settings</h1>
                <span
                    className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ${
                        settings.isConfigured ? 'bg-emerald-500/10 text-emerald-500' : 'bg-dim/10 text-dim'
                    }`}
                >
                    {settings.isConfigured ? <CheckCircle2 size={12} /> : <XCircle size={12} />}
                    {settings.isConfigured ? 'Configured' : 'Not configured'}
                </span>
            </div>
            <p className="mt-1 text-sm text-muted">
                SMTP settings used for every outgoing email — order confirmations, client invites, and test
                sends.
            </p>

            {props.flash?.success && (
                <p className="mt-4 rounded-[12px] bg-emerald-500/10 p-3 text-sm text-emerald-600">
                    {props.flash.success}
                </p>
            )}
            {props.flash?.error && (
                <p className="mt-4 rounded-[12px] bg-red-500/10 p-3 text-sm text-red-600">
                    {props.flash.error}
                </p>
            )}

            <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-[1fr_320px]">
                <form onSubmit={submit} className="neu flex flex-col gap-5 rounded-[16px] p-7">
                    <label className="flex items-center gap-2 text-sm text-ink">
                        <input
                            type="checkbox"
                            checked={data.enabled}
                            onChange={(e) => setData('enabled', e.target.checked)}
                        />
                        Enabled — use these settings instead of the server default
                    </label>

                    <Field label="Send mail through" htmlFor="driver">
                        <select
                            id="driver"
                            className={inputClasses}
                            value={data.driver}
                            onChange={(e) => setData('driver', e.target.value)}
                        >
                            <option value="smtp">SMTP server (the details below)</option>
                            <option value="sendmail">This server&apos;s own mail service (sendmail)</option>
                        </select>
                        {data.driver === 'sendmail' && (
                            <p className="mt-1.5 text-xs text-muted">
                                For hosts that block outgoing SMTP. Mail leaves from this server; the SMTP details
                                below are kept but not used.
                            </p>
                        )}
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="SMTP host" htmlFor="host">
                            <Input
                                id="host"
                                className={inputClasses}
                                value={data.host}
                                onChange={(e) => setData('host', e.target.value)}
                                placeholder="smtp.mailtrap.io"
                            />
                        </Field>
                        <Field label="Port" htmlFor="port">
                            <Input
                                id="port"
                                type="number"
                                className={inputClasses}
                                value={data.port}
                                onChange={(e) => setData('port', e.target.value)}
                                placeholder="587"
                            />
                        </Field>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Username" htmlFor="username">
                            <Input
                                id="username"
                                autoComplete="off"
                                className={inputClasses}
                                value={data.username}
                                onChange={(e) => setData('username', e.target.value)}
                            />
                        </Field>
                        <Field label="Password" htmlFor="password">
                            <PasswordInput
                                id="password"
                                autoComplete="new-password"
                                className={inputClasses}
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                placeholder={settings.hasPassword ? '•••••••••••• (leave blank to keep)' : ''}
                            />
                        </Field>
                    </div>

                    <Field label="Encryption" htmlFor="encryption">
                        <select
                            id="encryption"
                            className={inputClasses}
                            value={data.encryption}
                            onChange={(e) => setData('encryption', e.target.value)}
                        >
                            <option value="">None</option>
                            <option value="tls">TLS</option>
                            <option value="ssl">SSL</option>
                        </select>
                    </Field>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="From address" htmlFor="from_address">
                            <Input
                                id="from_address"
                                type="email"
                                className={inputClasses}
                                value={data.from_address}
                                onChange={(e) => setData('from_address', e.target.value)}
                                placeholder="enquiries@nexxbuild.org"
                            />
                        </Field>
                        <Field label="From name" htmlFor="from_name">
                            <Input
                                id="from_name"
                                className={inputClasses}
                                value={data.from_name}
                                onChange={(e) => setData('from_name', e.target.value)}
                                placeholder="NexxBuild"
                            />
                        </Field>
                    </div>

                    <Field label="Reply-to (optional)" htmlFor="reply_to">
                        <Input
                            id="reply_to"
                            type="email"
                            className={inputClasses}
                            value={data.reply_to}
                            onChange={(e) => setData('reply_to', e.target.value)}
                        />
                    </Field>

                    <div className="flex justify-end">
                        <Button type="submit" disabled={processing}>
                            Save
                        </Button>
                    </div>
                </form>

                <div className="neu h-fit rounded-[16px] p-6">
                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Send a test email
                    </p>
                    <p className="mt-1.5 text-xs text-dim">
                        Confirms your current settings actually work before you trust them.
                    </p>
                    <form onSubmit={sendTest} className="mt-4 flex flex-col gap-3">
                        <Input
                            type="email"
                            required
                            placeholder="you@example.com"
                            className={inputClasses}
                            value={testEmail}
                            onChange={(e) => setTestEmail(e.target.value)}
                        />
                        <Button type="submit" variant="secondary" disabled={testForm.processing}>
                            <Send size={14} />
                            Send test
                        </Button>
                    </form>
                </div>
            </div>
        </PortalLayout>
    );
}
