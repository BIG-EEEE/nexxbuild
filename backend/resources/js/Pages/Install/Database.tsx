import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, Loader2, XCircle } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { InstallLayout } from '@/Layouts/InstallLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { PasswordInput } from '@/components/ui/password-input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type Driver = 'mysql' | 'sqlite' | 'pgsql';

export default function InstallDatabase({ databaseReady }: { databaseReady: boolean }) {
    const { data, setData, post, processing, errors } = useForm({
        driver: 'mysql' as Driver,
        host: '127.0.0.1',
        port: '3306',
        database: '',
        username: '',
        password: '',
    });
    const [testing, setTesting] = useState(false);
    const [testResult, setTestResult] = useState<{ success: boolean; message: string } | null>(null);

    function getCsrfToken(): string {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    }

    async function testConnection() {
        setTesting(true);
        setTestResult(null);
        try {
            const response = await fetch('/install/database/test', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(data),
            });
            const result = (await response.json()) as { success: boolean; message: string };
            setTestResult(result);
        } catch {
            setTestResult({ success: false, message: 'Could not reach the server to test the connection.' });
        } finally {
            setTesting(false);
        }
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/install/database');
    }

    if (databaseReady) {
        return (
            <InstallLayout step="database" title="Database already connected" backHref="/install">
                <Head title="Install — Database" />
                <p className="text-sm leading-relaxed text-muted">
                    A database is already configured and migrated for this installation. You can continue to
                    the next step.
                </p>
                <div className="mt-7 flex justify-end">
                    <Button onClick={() => router.get('/install/application')}>Continue</Button>
                </div>
            </InstallLayout>
        );
    }

    return (
        <InstallLayout
            step="database"
            title="Connect your database"
            description="Enter the credentials for a database that already exists — the installer will create the schema for you."
            backHref="/install"
        >
            <Head title="Install — Database" />

            <form onSubmit={submit} className="flex flex-col gap-5">
                <Field label="Database driver" htmlFor="driver">
                    <select
                        id="driver"
                        className={inputClasses}
                        value={data.driver}
                        onChange={(e) => setData('driver', e.target.value as Driver)}
                    >
                        <option value="mysql">MySQL / MariaDB</option>
                        <option value="pgsql">PostgreSQL</option>
                        <option value="sqlite">SQLite</option>
                    </select>
                </Field>

                {data.driver !== 'sqlite' && (
                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-[2fr_1fr]">
                        <Field label="Host" htmlFor="host" error={errors.host}>
                            <Input
                                id="host"
                                className={inputClasses}
                                value={data.host}
                                onChange={(e) => setData('host', e.target.value)}
                                autoComplete="off"
                            />
                        </Field>
                        <Field label="Port" htmlFor="port" error={errors.port}>
                            <Input
                                id="port"
                                className={inputClasses}
                                value={data.port}
                                onChange={(e) => setData('port', e.target.value)}
                                autoComplete="off"
                            />
                        </Field>
                    </div>
                )}

                <Field
                    label={data.driver === 'sqlite' ? 'Database file path' : 'Database name'}
                    htmlFor="database"
                    error={errors.database}
                >
                    <Input
                        id="database"
                        className={inputClasses}
                        value={data.database}
                        onChange={(e) => setData('database', e.target.value)}
                        autoComplete="off"
                        placeholder={data.driver === 'sqlite' ? '/path/to/database.sqlite' : 'kmd'}
                    />
                </Field>

                {data.driver !== 'sqlite' && (
                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field label="Username" htmlFor="username" error={errors.username}>
                            <Input
                                id="username"
                                className={inputClasses}
                                value={data.username}
                                onChange={(e) => setData('username', e.target.value)}
                                autoComplete="off"
                            />
                        </Field>
                        <Field label="Password" htmlFor="password" error={errors.password}>
                            <PasswordInput
                                id="password"
                                className={inputClasses}
                                value={data.password}
                                onChange={(e) => setData('password', e.target.value)}
                                autoComplete="new-password"
                            />
                        </Field>
                    </div>
                )}

                {errors.database && !errors.host && <p className="text-sm text-red-500">{errors.database}</p>}
                {(errors as Record<string, string>).database_connection && (
                    <p className="text-sm text-red-500">
                        {(errors as Record<string, string>).database_connection}
                    </p>
                )}

                {testResult && (
                    <div
                        className={`flex items-start gap-2.5 rounded-[12px] border p-3.5 text-sm ${
                            testResult.success
                                ? 'border-emerald-500/25 bg-emerald-500/[0.06] text-emerald-700 dark:text-emerald-300'
                                : 'border-red-500/25 bg-red-500/[0.06] text-red-700 dark:text-red-300'
                        }`}
                    >
                        {testResult.success ? (
                            <CheckCircle2 size={16} className="mt-0.5 shrink-0" />
                        ) : (
                            <XCircle size={16} className="mt-0.5 shrink-0" />
                        )}
                        {testResult.message}
                    </div>
                )}

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Button type="button" variant="secondary" onClick={testConnection} disabled={testing}>
                        {testing && <Loader2 size={14} className="animate-spin" />}
                        Test connection
                    </Button>
                    <Button type="submit" disabled={processing}>
                        Continue
                    </Button>
                </div>
            </form>
        </InstallLayout>
    );
}
