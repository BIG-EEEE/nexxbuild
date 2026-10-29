import { useForm } from '@inertiajs/react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type ProfileUser = {
    id: number;
    name: string;
    email: string;
    client: { id: number; name: string } | null;
};

export default function ProfileEdit({ user }: { user: ProfileUser }) {
    const profileForm = useForm({ name: user.name });
    const passwordForm = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    function saveProfile(e: FormEvent) {
        e.preventDefault();
        profileForm.put('/portal/profile', { preserveScroll: true });
    }

    function savePassword(e: FormEvent) {
        e.preventDefault();
        passwordForm.put('/portal/profile/password', {
            preserveScroll: true,
            onSuccess: () => passwordForm.reset(),
        });
    }

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Profile</h1>

            <div className="mt-8 grid gap-6 sm:grid-cols-2">
                <form onSubmit={saveProfile} className="neu flex flex-col gap-4 rounded-[16px] p-6">
                    <h2 className="font-medium">Details</h2>
                    <Field label="Name" htmlFor="name" error={profileForm.errors.name}>
                        <Input
                            id="name"
                            className={inputClasses}
                            value={profileForm.data.name}
                            onChange={(e) => profileForm.setData('name', e.target.value)}
                        />
                    </Field>
                    <Field label="Email" htmlFor="email">
                        <Input id="email" className={inputClasses} value={user.email} disabled />
                    </Field>
                    {user.client && (
                        <Field label="Organization" htmlFor="org">
                            <Input id="org" className={inputClasses} value={user.client.name} disabled />
                        </Field>
                    )}
                    <div className="flex justify-end">
                        <Button type="submit" disabled={profileForm.processing}>
                            Save changes
                        </Button>
                    </div>
                </form>

                <form onSubmit={savePassword} className="neu flex flex-col gap-4 rounded-[16px] p-6">
                    <h2 className="font-medium">Password</h2>
                    <Field
                        label="Current password"
                        htmlFor="current_password"
                        error={passwordForm.errors.current_password}
                    >
                        <Input
                            id="current_password"
                            type="password"
                            className={inputClasses}
                            value={passwordForm.data.current_password}
                            onChange={(e) => passwordForm.setData('current_password', e.target.value)}
                        />
                    </Field>
                    <Field label="New password" htmlFor="password" error={passwordForm.errors.password}>
                        <Input
                            id="password"
                            type="password"
                            className={inputClasses}
                            value={passwordForm.data.password}
                            onChange={(e) => passwordForm.setData('password', e.target.value)}
                        />
                    </Field>
                    <Field label="Confirm new password" htmlFor="password_confirmation">
                        <Input
                            id="password_confirmation"
                            type="password"
                            className={inputClasses}
                            value={passwordForm.data.password_confirmation}
                            onChange={(e) => passwordForm.setData('password_confirmation', e.target.value)}
                        />
                    </Field>
                    <div className="flex justify-end">
                        <Button type="submit" disabled={passwordForm.processing}>
                            Update password
                        </Button>
                    </div>
                </form>
            </div>
        </PortalLayout>
    );
}
