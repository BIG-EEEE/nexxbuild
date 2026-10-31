import { Head, useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';
import { InstallLayout } from '@/Layouts/InstallLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export default function InstallApplication({
    appName,
    appUrl,
    timezone,
    timezones,
}: {
    appName: string;
    appUrl: string;
    timezone: string;
    timezones: string[];
}) {
    const { data, setData, post, processing, errors } = useForm({
        name: appName,
        url: appUrl,
        timezone,
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/install/application');
    }

    return (
        <InstallLayout
            step="application"
            title="Configure your application"
            description="This becomes your platform's name and default settings — you can change it later from Settings."
            backHref="/install/database"
        >
            <Head title="Install — Application" />

            <form onSubmit={submit} className="flex flex-col gap-5">
                <Field label="Application / business name" htmlFor="name" error={errors.name}>
                    <Input
                        id="name"
                        className={inputClasses}
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        autoComplete="organization"
                    />
                </Field>
                <Field label="Application URL" htmlFor="url" error={errors.url}>
                    <Input
                        id="url"
                        className={inputClasses}
                        value={data.url}
                        onChange={(e) => setData('url', e.target.value)}
                        placeholder="https://your-domain.com"
                        autoComplete="url"
                    />
                </Field>
                <Field label="Timezone" htmlFor="timezone" error={errors.timezone}>
                    <select
                        id="timezone"
                        className={inputClasses}
                        value={data.timezone}
                        onChange={(e) => setData('timezone', e.target.value)}
                    >
                        {timezones.map((tz) => (
                            <option key={tz} value={tz}>
                                {tz}
                            </option>
                        ))}
                    </select>
                </Field>

                <div className="mt-2 flex justify-end">
                    <Button type="submit" disabled={processing}>
                        Continue
                    </Button>
                </div>
            </form>
        </InstallLayout>
    );
}
