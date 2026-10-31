import { Head, useForm } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { type FormEvent } from 'react';
import AuthLayout from '@/Layouts/AuthLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

export default function Onboarding({
    user,
    client,
}: {
    user: { name: string; email: string };
    client: { id: number; name: string } | null;
}) {
    const { data, setData, post, processing, errors } = useForm({ name: user.name });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/portal/onboarding');
    }

    return (
        <AuthLayout title="Welcome" description="A couple of quick things before you get started.">
            <Head title="Welcome" />

            <form onSubmit={submit} className="flex flex-col gap-4">
                <Field label="Your name" htmlFor="name" error={errors.name}>
                    <Input
                        id="name"
                        autoFocus
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                    />
                </Field>

                <Field label="Email" htmlFor="email">
                    <Input id="email" value={user.email} disabled />
                </Field>

                {client && (
                    <Field label="Organization" htmlFor="org">
                        <Input id="org" value={client.name} disabled />
                    </Field>
                )}

                <div className="neu-subtle mt-2 rounded-[14px] p-4 text-sm text-muted">
                    Once inside, you&apos;ll see your project&apos;s status, milestones, and files — and a
                    place to ask for anything you need.
                </div>

                <Button type="submit" disabled={processing} className="w-full justify-center">
                    Enter portal
                    <ArrowRight size={16} />
                </Button>
            </form>
        </AuthLayout>
    );
}
