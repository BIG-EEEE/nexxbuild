import { forwardRef } from 'react';
import { cn } from '@/lib/utils';

export const Input = forwardRef<HTMLInputElement, React.InputHTMLAttributes<HTMLInputElement>>(
    ({ className, ...props }, ref) => (
        <input
            ref={ref}
            className={cn(
                'h-11 w-full rounded-[var(--radius-md)] border border-divider bg-canvas px-3.5 text-sm text-ink placeholder:text-dim focus-visible:border-accent',
                className,
            )}
            {...props}
        />
    ),
);
Input.displayName = 'Input';
