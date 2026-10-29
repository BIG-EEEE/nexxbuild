import { Head, useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';
import { InstallLayout } from '@/Layouts/InstallLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export default function InstallAdmin() {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/install/admin');
    }

    return (
        <InstallLayout
            step="admin"
            title="Create your Super Admin account"
            description="This is the real account you'll sign in with — full platform access, right after installation."
            backHref="/install/application"
        >
            <Head title="Install — Super Admin" />

            <form onSubmit={submit} className="flex flex-col gap-5">
                <Field label="Full name" htmlFor="name" error={errors.name}>
                    <Input
                        id="name"
                        className={inputClasses}
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        autoComplete="name"
                    />
                </Field>
                <Field label="Email" htmlFor="email" error={errors.email}>
                    <Input
                        id="email"
                        type="email"
                        className={inputClasses}
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        autoComplete="email"
                    />
                </Field>
                <div className="grid gap-5 sm:grid-cols-2">
                    <Field label="Password" htmlFor="password" error={errors.password}>
                        <Input
                            id="password"
                            type="password"
                            className={inputClasses}
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            autoComplete="new-password"
                        />
                    </Field>
                    <Field label="Confirm password" htmlFor="password_confirmation">
                        <Input
                            id="password_confirmation"
                            type="password"
                            className={inputClasses}
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            autoComplete="new-password"
                        />
                    </Field>
                </div>
                <p className="text-xs text-dim">At least 8 characters. This is not recoverable from here.</p>

                <div className="mt-2 flex justify-end">
                    <Button type="submit" disabled={processing}>
                        Create Super Admin & finish
                    </Button>
                </div>
            </form>
        </InstallLayout>
    );
}
