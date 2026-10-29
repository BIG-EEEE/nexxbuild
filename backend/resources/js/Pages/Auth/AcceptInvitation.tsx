import { Head, useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';
import AuthLayout from '@/Layouts/AuthLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

export default function AcceptInvitation({
    token,
    email,
    role,
}: {
    token: string;
    email: string;
    role: string;
}) {
    const { data, setData, post, processing, errors } = useForm({
        name: '',
        password: '',
        password_confirmation: '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post(`/invitations/${token}/accept`);
    }

    return (
        <AuthLayout title="You're invited" description={`Join as ${role} — ${email}`}>
            <Head title="Accept invitation" />

            <form onSubmit={submit} className="flex flex-col gap-4">
                <Field label="Full name" htmlFor="name" error={errors.name}>
                    <Input
                        id="name"
                        autoFocus
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                    />
                </Field>

                <Field label="Password" htmlFor="password" error={errors.password}>
                    <Input
                        id="password"
                        type="password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                    />
                </Field>

                <Field label="Confirm password" htmlFor="password_confirmation">
                    <Input
                        id="password_confirmation"
                        type="password"
                        value={data.password_confirmation}
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                    />
                </Field>

                <Button type="submit" disabled={processing} className="w-full justify-center">
                    Create account
                </Button>
            </form>
        </AuthLayout>
    );
}
