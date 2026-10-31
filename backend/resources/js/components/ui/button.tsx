import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import { forwardRef } from 'react';
import { cn } from '@/lib/utils';

const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-[var(--radius-lg)] text-sm font-medium transition-[transform,background-color,border-color,color] duration-150 ease-out disabled:pointer-events-none disabled:opacity-50 [&_svg]:size-4 [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                primary: 'bg-accent text-accent-ink hover:-translate-y-px active:translate-y-0',
                secondary:
                    'border border-divider text-ink bg-transparent hover:bg-surface hover:-translate-y-px active:translate-y-0',
                ghost: 'text-ink hover:bg-surface',
                link: 'text-accent underline-offset-4 hover:underline',
            },
            size: {
                sm: 'h-9 px-4 text-[13px]',
                md: 'h-11 px-5',
                lg: 'h-12 px-6 text-[15px]',
            },
        },
        defaultVariants: {
            variant: 'primary',
            size: 'md',
        },
    },
);

export interface ButtonProps
    extends React.ButtonHTMLAttributes<HTMLButtonElement>, VariantProps<typeof buttonVariants> {
    asChild?: boolean;
}

export const Button = forwardRef<HTMLButtonElement, ButtonProps>(
    ({ className, variant, size, asChild = false, ...props }, ref) => {
        const Comp = asChild ? Slot : 'button';
        return <Comp ref={ref} className={cn(buttonVariants({ variant, size, className }))} {...props} />;
    },
);
Button.displayName = 'Button';
