import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Briefcase, Sparkles, User } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import AuthLayout from '@/Layouts/AuthLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { PasswordInput } from '@/components/ui/password-input';

type Audience = 'staff' | 'client';

type DemoAccount = {
    key: string;
    role: string;
    label: string;
    headline: string;
    email: string;
    password: string;
};

function DemoAccountChips({
    accounts,
    onUse,
}: {
    accounts: DemoAccount[];
    onUse: (account: DemoAccount) => void;
}) {
    return (
        <div className="mb-5 rounded-[12px] border border-divider bg-canvas p-3.5">
            <p className="flex items-center gap-1.5 text-xs font-medium text-muted">
                <Sparkles size={12} className="text-accent" />
                Live demo — pick an account to fill the form below
            </p>
            <div className="mt-2.5 flex flex-wrap gap-2">
                {accounts.map((account) => (
                    <button
                        key={account.key}
                        type="button"
                        onClick={() => onUse(account)}
                        title={account.headline}
                        className="rounded-full border border-divider px-3 py-1.5 text-xs font-medium text-ink transition-colors hover:border-accent hover:text-accent"
                    >
                        {account.label}
                    </button>
                ))}
            </div>
        </div>
    );
}

function GoogleButton() {
    return (
        <a
            href="/auth/google/redirect"
            className="flex w-full items-center justify-center gap-2 rounded-[12px] border border-divider py-2.5 text-sm font-medium text-ink transition-colors hover:bg-canvas"
        >
            <svg width="16" height="16" viewBox="0 0 48 48" aria-hidden="true">
                <path
                    fill="#FFC107"
                    d="M43.6 20.5H42V20H24v8h11.3c-1.6 4.7-6.1 8-11.3 8-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.6 6.1 29.6 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.7-.4-3.5z"
                />
                <path
                    fill="#FF3D00"
                    d="m6.3 14.7 6.6 4.8C14.6 15.9 18.9 13 24 13c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.6 7.1 29.6 5 24 5c-7.4 0-13.7 4.2-16.9 10.3-.3.5-.6 1-.8 1.4z"
                />
                <path
                    fill="#4CAF50"
                    d="M24 44c5.5 0 10.4-2.1 14.1-5.6l-6.5-5.5C29.6 34.7 27 35.5 24 35.5c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.3 39.7 16.1 44 24 44z"
                />
                <path
                    fill="#1976D2"
                    d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.1-4.1 5.4l6.5 5.5C39.9 37.1 44 31.3 44 24c0-1.3-.1-2.7-.4-3.5z"
                />
            </svg>
            Continue with Google
        </a>
    );
}

export default function Login({
    status,
    demoAccounts,
    googleEnabled,
}: {
    status?: string;
    demoAccounts: DemoAccount[] | null;
    googleEnabled: boolean;
}) {
    // Headless mode (NexxBuild): there is only the team sign-in, so skip the portal chooser.
    const { headless } = usePage<{ headless?: boolean }>().props;
    const [audience, setAudience] = useState<Audience | null>(headless ? 'staff' : null);
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/login');
    }

    function useAccount(account: DemoAccount) {
        setData({ ...data, email: account.email, password: account.password });
    }

    const relevantAccounts =
        demoAccounts?.filter((account) =>
            audience === 'client' ? account.key === 'client' : account.key !== 'client',
        ) ?? [];

    if (audience === null) {
        return (
            <AuthLayout title="Access Portal" description="Choose how you're signing in.">
                <Head title="Access Portal" />

                {status && <p className="mb-4 text-sm text-green-500">{status}</p>}

                <div className="flex flex-col gap-3">
                    <button
                        type="button"
                        onClick={() => setAudience('staff')}
                        className="neu flex items-center gap-3 rounded-[14px] p-4 text-left transition-colors hover:bg-canvas"
                    >
                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-accent/10 text-accent">
                            <Briefcase size={18} />
                        </span>
                        <span>
                            <span className="block text-sm font-medium text-ink">Staff</span>
                            <span className="block text-xs text-dim">NexxBuild team sign in</span>
                        </span>
                    </button>

                    <button
                        type="button"
                        onClick={() => setAudience('client')}
                        className="neu flex items-center gap-3 rounded-[14px] p-4 text-left transition-colors hover:bg-canvas"
                    >
                        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-accent/10 text-accent">
                            <User size={18} />
                        </span>
                        <span>
                            <span className="block text-sm font-medium text-ink">Client</span>
                            <span className="block text-xs text-dim">Project portal sign in</span>
                        </span>
                    </button>
                </div>

                <p className="mt-6 text-center text-xs text-dim">
                    Client portal access is set up by NexxBuild once you&apos;re onboarded as a client.
                </p>
            </AuthLayout>
        );
    }

    return (
        <AuthLayout
            title={headless ? 'Sign in' : audience === 'staff' ? 'Staff sign in' : 'Client sign in'}
            description={
                audience === 'staff'
                    ? 'Portal access for the NexxBuild team.'
                    : 'Portal access for NexxBuild clients.'
            }
        >
            <Head title="Sign in" />

            {!headless && (
                <button
                    type="button"
                    onClick={() => setAudience(null)}
                    className="mb-5 inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
                >
                    <ArrowLeft size={14} />
                    Choose a different portal
                </button>
            )}

            {status && <p className="mb-4 text-sm text-green-500">{status}</p>}

            {relevantAccounts.length > 0 && (
                <DemoAccountChips accounts={relevantAccounts} onUse={useAccount} />
            )}

            <form onSubmit={submit} className="flex flex-col gap-4">
                <Field label="Email" htmlFor="email" error={errors.email}>
                    <Input
                        id="email"
                        type="email"
                        autoComplete="username"
                        autoFocus
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                    />
                </Field>

                <Field label="Password" htmlFor="password" error={errors.password}>
                    <PasswordInput
                        id="password"
                        autoComplete="current-password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                    />
                </Field>

                <div className="flex items-center justify-between text-sm">
                    <label className="flex items-center gap-2 text-muted">
                        <input
                            type="checkbox"
                            checked={data.remember}
                            onChange={(e) => setData('remember', e.target.checked)}
                            className="rounded border-divider"
                        />
                        Remember me
                    </label>
                    <Link href="/forgot-password" className="text-accent hover:underline">
                        Forgot password?
                    </Link>
                </div>

                <Button type="submit" disabled={processing} className="w-full justify-center">
                    Sign in
                </Button>
            </form>

            {googleEnabled && (
                <>
                    <div className="my-5 flex items-center gap-3 text-xs text-dim">
                        <span className="h-px flex-1 bg-divider" />
                        or
                        <span className="h-px flex-1 bg-divider" />
                    </div>
                    <GoogleButton />
                </>
            )}
        </AuthLayout>
    );
}
