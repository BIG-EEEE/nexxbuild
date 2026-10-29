import { Head, useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';
import AuthLayout from '@/Layouts/AuthLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

export default function ForgotPassword({ status }: { status?: string }) {
    const { data, setData, post, processing, errors } = useForm({ email: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/forgot-password');
    }

    return (
        <AuthLayout title="Forgot password" description="We'll email you a link to reset it.">
            <Head title="Forgot password" />

            {status && <p className="mb-4 text-sm text-green-500">{status}</p>}

            <form onSubmit={submit} className="flex flex-col gap-4">
                <Field label="Email" htmlFor="email" error={errors.email}>
                    <Input
                        id="email"
                        type="email"
                        autoFocus
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                    />
                </Field>

                <Button type="submit" disabled={processing} className="w-full justify-center">
                    Email reset link
                </Button>
            </form>
        </AuthLayout>
    );
}
