import { router } from '@inertiajs/react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';

type NotificationItem = {
    id: string;
    data: { message?: string };
    read_at: string | null;
    created_at: string;
};

export default function NotificationsIndex({ notifications }: { notifications: NotificationItem[] }) {
    const hasUnread = notifications.some((n) => !n.read_at);

    function open(notification: NotificationItem) {
        router.post(`/portal/notifications/${notification.id}/read`);
    }

    return (
        <PortalLayout>
            <div className="flex items-center justify-between gap-4">
                <h1 className="font-display text-2xl font-semibold tracking-tight">Notifications</h1>
                {hasUnread && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() => router.post('/portal/notifications/read-all')}
                    >
                        Mark all read
                    </Button>
                )}
            </div>

            <div className="neu mt-8 divide-y divide-divider rounded-[16px]">
                {notifications.length === 0 && (
                    <p className="p-6 text-sm text-muted">Nothing yet — you&apos;re all caught up.</p>
                )}
                {notifications.map((notification) => (
                    <button
                        key={notification.id}
                        type="button"
                        onClick={() => open(notification)}
                        className="flex w-full items-center justify-between gap-4 p-5 text-left transition-colors hover:bg-canvas"
                    >
                        <div className="flex items-center gap-3">
                            {!notification.read_at && (
                                <span className="h-2 w-2 shrink-0 rounded-full bg-accent" />
                            )}
                            <p className={`text-sm ${notification.read_at ? 'text-muted' : 'text-ink'}`}>
                                {notification.data.message ?? 'Notification'}
                            </p>
                        </div>
                        <span className="shrink-0 text-xs text-dim">
                            {new Date(notification.created_at).toLocaleString()}
                        </span>
                    </button>
                ))}
            </div>
        </PortalLayout>
    );
}
