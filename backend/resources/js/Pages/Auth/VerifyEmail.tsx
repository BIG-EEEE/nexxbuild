import { Head, useForm } from '@inertiajs/react';
import AuthLayout from '@/Layouts/AuthLayout';
import { Button } from '@/components/ui/button';

export default function VerifyEmail({ status }: { status?: string }) {
    const { post, processing } = useForm({});

    return (
        <AuthLayout
            title="Verify your email"
            description="Check your inbox for a verification link before continuing."
        >
            <Head title="Verify email" />

            {status === 'verification-link-sent' && (
                <p className="mb-4 text-sm text-green-500">
                    A new verification link has been sent to your email address.
                </p>
            )}

            <Button
                onClick={() => post('/email/verification-notification')}
                disabled={processing}
                className="w-full justify-center"
            >
                Resend verification email
            </Button>
        </AuthLayout>
    );
}
