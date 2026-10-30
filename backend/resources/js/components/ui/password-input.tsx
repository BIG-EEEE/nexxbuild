import { forwardRef, useState } from 'react';
import { Eye, EyeOff } from 'lucide-react';
import { cn } from '@/lib/utils';
import { Input } from '@/components/ui/input';

/**
 * Real request: every password field in the admin needs a show/hide eye
 * icon — found while debugging the Email Settings SMTP password, where
 * there was no way to actually see what had been typed/saved. Wraps
 * `Input` rather than duplicating its styling; defaults masked (type
 * stays 'password' until toggled) so nothing becomes accidentally more
 * visible than before by default.
 */
export const PasswordInput = forwardRef<HTMLInputElement, React.InputHTMLAttributes<HTMLInputElement>>(
    ({ className, ...props }, ref) => {
        const [visible, setVisible] = useState(false);

        return (
            <div className="relative">
                <Input ref={ref} type={visible ? 'text' : 'password'} className={cn('pr-10', className)} {...props} />
                <button
                    type="button"
                    onClick={() => setVisible((v) => !v)}
                    className="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-dim hover:text-ink focus-visible:text-ink"
                    aria-label={visible ? 'Hide password' : 'Show password'}
                    aria-pressed={visible}
                >
                    {visible ? <EyeOff className="size-4" aria-hidden="true" /> : <Eye className="size-4" aria-hidden="true" />}
                </button>
            </div>
        );
    },
);
PasswordInput.displayName = 'PasswordInput';
