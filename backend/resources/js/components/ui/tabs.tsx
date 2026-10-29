import * as TabsPrimitive from '@radix-ui/react-tabs';
import { cn } from '@/lib/utils';

export const Tabs = TabsPrimitive.Root;

export function TabsList({ className, ...props }: React.ComponentProps<typeof TabsPrimitive.List>) {
    return (
        <TabsPrimitive.List
            className={cn(
                'neu-subtle inline-flex max-w-full items-center gap-1 overflow-x-auto rounded-full bg-canvas p-1.5',
                className,
            )}
            {...props}
        />
    );
}

export function TabsTrigger({ className, ...props }: React.ComponentProps<typeof TabsPrimitive.Trigger>) {
    return (
        <TabsPrimitive.Trigger
            className={cn(
                'shrink-0 whitespace-nowrap rounded-full px-4 py-2 text-sm font-medium text-dim transition-colors',
                'hover:text-ink',
                'data-[state=active]:bg-accent data-[state=active]:text-accent-ink',
                'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent',
                className,
            )}
            {...props}
        />
    );
}

export function TabsContent({ className, ...props }: React.ComponentProps<typeof TabsPrimitive.Content>) {
    return <TabsPrimitive.Content className={cn('mt-8 focus-visible:outline-none', className)} {...props} />;
}
