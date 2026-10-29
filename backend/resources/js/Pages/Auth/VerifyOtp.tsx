import { Head, router } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { type ClipboardEvent, type FormEvent, type KeyboardEvent, useEffect, useRef, useState } from 'react';
import AuthLayout from '@/Layouts/AuthLayout';
import { Button } from '@/components/ui/button';

const CODE_LENGTH = 6;

function useCountdown(expiresAt: string) {
    // Date.now() only ever runs inside the useState lazy initializer
    // (exempt from the "components must be pure" rule, same as useRef's
    // initial-value callback) or the interval callback — never directly
    // in the render body. Ticking down uses the pure updater form of
    // setState. If expiresAt itself changes (a resend swaps in a fresh
    // expiry), the caller remounts this by keying its subtree on
    // expiresAt rather than resyncing here via an effect.
    const [secondsLeft, setSecondsLeft] = useState(() =>
        Math.max(0, Math.floor((new Date(expiresAt).getTime() - Date.now()) / 1000)),
    );

    useEffect(() => {
        const interval = setInterval(() => {
            setSecondsLeft((s) => Math.max(0, s - 1));
        }, 1000);

        return () => clearInterval(interval);
    }, []);

    return secondsLeft;
}

export default function VerifyOtp(props: {
    demoCode: string | null;
    expiresInMinutes: number;
    expiresAt: string;
}) {
    // Keyed on expiresAt so a resend (which swaps in a fresh expiry via
    // new page props) fully remounts the form below, resetting the
    // countdown and digit inputs cleanly instead of needing an effect to
    // resync them.
    return <OtpForm key={props.expiresAt} {...props} />;
}

function OtpForm({
    demoCode,
    expiresInMinutes,
    expiresAt,
}: {
    demoCode: string | null;
    expiresInMinutes: number;
    expiresAt: string;
}) {
    const [digits, setDigits] = useState<string[]>(Array(CODE_LENGTH).fill(''));
    const [processing, setProcessing] = useState(false);
    const [resending, setResending] = useState(false);
    const [codeError, setCodeError] = useState<string | null>(null);
    const inputRefs = useRef<Array<HTMLInputElement | null>>([]);
    const secondsLeft = useCountdown(expiresAt);
    const expired = secondsLeft <= 0;

    useEffect(() => {
        inputRefs.current[0]?.focus();
    }, []);

    function setDigit(index: number, value: string) {
        const next = [...digits];
        next[index] = value;
        setDigits(next);
    }

    function handleChange(index: number, value: string) {
        const clean = value.replace(/\D/g, '').slice(-1);
        setDigit(index, clean);
        setCodeError(null);

        if (clean && index < CODE_LENGTH - 1) {
            inputRefs.current[index + 1]?.focus();
        }
    }

    function handleKeyDown(index: number, e: KeyboardEvent<HTMLInputElement>) {
        if (e.key === 'Backspace' && !digits[index] && index > 0) {
            inputRefs.current[index - 1]?.focus();
        }
    }

    function handlePaste(e: ClipboardEvent<HTMLInputElement>) {
        const pasted = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, CODE_LENGTH);

        if (pasted.length === 0) {
            return;
        }

        e.preventDefault();
        const next = Array(CODE_LENGTH).fill('');
        pasted.split('').forEach((char, i) => (next[i] = char));
        setDigits(next);
        setCodeError(null);
        inputRefs.current[Math.min(pasted.length, CODE_LENGTH - 1)]?.focus();
    }

    function submit(e: FormEvent) {
        e.preventDefault();
        const code = digits.join('');

        if (code.length !== CODE_LENGTH) {
            setCodeError('Enter all 6 digits.');

            return;
        }

        setProcessing(true);
        router.post(
            '/otp/verify',
            { code },
            {
                onError: (errors) => {
                    setCodeError(errors.code ?? 'That code is incorrect or has expired.');
                    setDigits(Array(CODE_LENGTH).fill(''));
                    inputRefs.current[0]?.focus();
                },
                onFinish: () => setProcessing(false),
            },
        );
    }

    function resend() {
        setResending(true);
        setDigits(Array(CODE_LENGTH).fill(''));
        setCodeError(null);
        router.post(
            '/otp/resend',
            {},
            {
                onFinish: () => {
                    setResending(false);
                    inputRefs.current[0]?.focus();
                },
            },
        );
    }

    const minutes = Math.floor(secondsLeft / 60);
    const seconds = secondsLeft % 60;

    return (
        <AuthLayout
            title="Enter your code"
            description={`We sent a 6-digit code to your email — it expires in ${expiresInMinutes} minutes.`}
        >
            <Head title="Verify code" />

            {demoCode && (
                <div className="mb-5 flex items-center gap-2.5 rounded-[12px] border border-accent/30 bg-accent/10 px-4 py-3">
                    <ShieldCheck size={16} className="shrink-0 text-accent" />
                    <p className="text-sm text-ink">
                        Demo mode — your code is{' '}
                        <span className="font-mono font-semibold tracking-wider">{demoCode}</span>
                    </p>
                </div>
            )}

            <form onSubmit={submit} className="flex flex-col gap-5">
                <div>
                    <div className="flex justify-between gap-2" onPaste={handlePaste}>
                        {digits.map((digit, index) => (
                            <input
                                key={index}
                                ref={(el) => {
                                    inputRefs.current[index] = el;
                                }}
                                type="text"
                                inputMode="numeric"
                                autoComplete={index === 0 ? 'one-time-code' : 'off'}
                                maxLength={1}
                                value={digit}
                                onChange={(e) => handleChange(index, e.target.value)}
                                onKeyDown={(e) => handleKeyDown(index, e)}
                                disabled={processing}
                                className="input-inset h-12 w-full rounded-[10px] border border-divider bg-canvas text-center text-lg font-semibold text-ink transition-colors focus-visible:border-accent focus-visible:outline-none disabled:opacity-50"
                                aria-label={`Digit ${index + 1}`}
                            />
                        ))}
                    </div>
                    {codeError && <p className="mt-2 text-sm text-red-500">{codeError}</p>}
                </div>

                <p className="text-center text-xs text-dim">
                    {expired ? (
                        'This code has expired — request a new one below.'
                    ) : (
                        <>
                            Expires in{' '}
                            <span className="font-medium text-ink">
                                {minutes}:{seconds.toString().padStart(2, '0')}
                            </span>
                        </>
                    )}
                </p>

                <Button type="submit" disabled={processing || expired} className="w-full justify-center">
                    {processing ? 'Verifying…' : 'Verify & sign in'}
                </Button>

                <button
                    type="button"
                    onClick={resend}
                    disabled={resending}
                    className="text-center text-sm text-muted transition-colors hover:text-ink disabled:opacity-50"
                >
                    {resending ? 'Sending…' : "Didn't get a code? Resend"}
                </button>
            </form>
        </AuthLayout>
    );
}
