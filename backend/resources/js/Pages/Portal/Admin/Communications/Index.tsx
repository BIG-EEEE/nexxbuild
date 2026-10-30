import { Link } from '@inertiajs/react';
import { AlertTriangle, FileText, FileSpreadsheet, ListChecks, Mail, MessageSquare } from 'lucide-react';
import PortalLayout from '@/Layouts/PortalLayout';

export default function CommunicationsIndex({
    failedEmailCount,
    smsAvailable,
}: {
    failedEmailCount: number;
    smsAvailable: boolean;
}) {
    const cards = [
        {
            href: '/portal/admin/communications/email/settings',
            icon: Mail,
            label: 'Email settings',
            description: 'SMTP configuration used for every outgoing email.',
        },
        {
            href: '/portal/admin/communications/email/templates',
            icon: FileText,
            label: 'Email templates',
            description: 'Customize subject, intro, and sign-off for platform emails.',
        },
        {
            href: '/portal/admin/communications/documents',
            icon: FileSpreadsheet,
            label: 'Documents',
            description: 'Preview the order confirmation, invoice and receipt, as an email and as a PDF.',
        },
        {
            href: '/portal/admin/communications/email/log',
            icon: ListChecks,
            label: 'Email log',
            description: 'Every email the platform has sent, and whether it succeeded.',
            badge: failedEmailCount > 0 ? `${failedEmailCount} failed` : undefined,
        },
        ...(smsAvailable
            ? [
                  {
                      href: '/portal/admin/communications/sms/settings',
                      icon: MessageSquare,
                      label: 'SMS settings',
                      description: 'Configure any HTTP-based SMS provider for outgoing text messages.',
                  },
              ]
            : []),
    ];

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Communications</h1>
            <p className="mt-1 text-sm text-muted">
                Configure outgoing email and review what the platform has sent.
            </p>

            <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {cards.map((card) => (
                    <Link
                        key={card.href}
                        href={card.href}
                        className="neu flex flex-col gap-3 rounded-[16px] p-6 transition-colors hover:bg-surface/60"
                    >
                        <div className="flex items-center justify-between">
                            <span className="flex h-10 w-10 items-center justify-center rounded-[10px] bg-accent/10 text-accent">
                                <card.icon size={18} />
                            </span>
                            {card.badge && (
                                <span className="inline-flex items-center gap-1 rounded-full bg-red-500/10 px-2.5 py-1 text-[11px] font-medium text-red-500">
                                    <AlertTriangle size={11} />
                                    {card.badge}
                                </span>
                            )}
                        </div>
                        <div>
                            <p className="font-medium text-ink">{card.label}</p>
                            <p className="mt-1 text-sm text-muted">{card.description}</p>
                        </div>
                    </Link>
                ))}
            </div>
        </PortalLayout>
    );
}
