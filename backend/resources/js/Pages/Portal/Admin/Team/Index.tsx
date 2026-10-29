import { Link, router, useForm } from '@inertiajs/react';
import { Clock, Mail, Plus, Power, UserCog } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

const ROLES = ['Super Admin', 'Admin', 'Project Manager', 'Developer'] as const;

type StaffMember = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    created_at: string;
    roles: { id: number; name: string }[];
};

type PendingInvitation = {
    id: number;
    email: string;
    role: string;
    expires_at: string;
    created_at: string;
    inviter: { name: string } | null;
};

function InviteDialog() {
    const [open, setOpen] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        role: 'Developer' as (typeof ROLES)[number],
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/portal/admin/team/invite', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setOpen(false);
            },
        });
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button size="sm">
                    <Plus size={14} />
                    Invite team member
                </Button>
            </DialogTrigger>
            <DialogContent size="sm">
                <DialogHeader>
                    <DialogTitle>Invite a team member</DialogTitle>
                    <DialogDescription>
                        They&apos;ll receive an email with a link to set their own password.
                    </DialogDescription>
                </DialogHeader>
                <form onSubmit={submit} className="flex flex-col gap-4">
                    <Field label="Email" htmlFor="invite_email" error={errors.email}>
                        <Input
                            id="invite_email"
                            type="email"
                            className={inputClasses}
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            autoComplete="off"
                        />
                    </Field>
                    <Field label="Role" htmlFor="invite_role" error={errors.role}>
                        <select
                            id="invite_role"
                            className={inputClasses}
                            value={data.role}
                            onChange={(e) => setData('role', e.target.value as (typeof ROLES)[number])}
                        >
                            {ROLES.map((role) => (
                                <option key={role} value={role}>
                                    {role}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Button type="submit" disabled={processing} className="self-end">
                        Send invitation
                    </Button>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function StaffRow({ member, isSelf }: { member: StaffMember; isSelf: boolean }) {
    const currentRole = member.roles[0]?.name ?? 'Developer';
    const [role, setRole] = useState(currentRole);

    function saveRole(nextRole: string) {
        setRole(nextRole);
        router.put(
            `/portal/admin/team/${member.id}/role`,
            { role: nextRole },
            { preserveScroll: true, onError: () => setRole(currentRole) },
        );
    }

    function toggleActive() {
        const verb = member.is_active ? 'deactivate' : 'reactivate';
        if (confirm(`Are you sure you want to ${verb} ${member.name}?`)) {
            router.patch(`/portal/admin/team/${member.id}/active`, {}, { preserveScroll: true });
        }
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 p-4">
            <Link
                href={`/portal/admin/team/${member.id}`}
                className="flex min-w-0 items-center gap-3 hover:opacity-80"
            >
                <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-accent/10">
                    <UserCog size={15} className="text-accent" />
                </div>
                <div className="min-w-0">
                    <p className="flex items-center gap-2 text-sm font-medium text-ink">
                        {member.name}
                        {!member.is_active && (
                            <span className="rounded-full bg-red-500/10 px-2 py-0.5 text-[10px] font-semibold text-red-600 dark:text-red-400">
                                Deactivated
                            </span>
                        )}
                    </p>
                    <p className="text-xs text-dim">{member.email}</p>
                </div>
            </Link>
            <div className="flex items-center gap-2">
                <select
                    value={role}
                    onChange={(e) => saveRole(e.target.value)}
                    disabled={isSelf}
                    className="input-inset h-9 rounded-[10px] border border-divider bg-canvas px-2.5 text-xs text-ink disabled:opacity-50"
                >
                    {ROLES.map((r) => (
                        <option key={r} value={r}>
                            {r}
                        </option>
                    ))}
                </select>
                <button
                    type="button"
                    onClick={toggleActive}
                    disabled={isSelf}
                    aria-label={member.is_active ? 'Deactivate' : 'Reactivate'}
                    title={isSelf ? 'You cannot deactivate your own account' : undefined}
                    className={`flex h-9 w-9 items-center justify-center rounded-[10px] transition-colors disabled:opacity-30 ${
                        member.is_active
                            ? 'text-dim hover:bg-canvas hover:text-red-500'
                            : 'text-dim hover:bg-canvas hover:text-emerald-500'
                    }`}
                >
                    <Power size={15} />
                </button>
            </div>
        </div>
    );
}

export default function TeamIndex({
    staff,
    pendingInvitations,
    authUserId,
}: {
    staff: StaffMember[];
    pendingInvitations: PendingInvitation[];
    authUserId: number;
}) {
    return (
        <PortalLayout>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">Team</h1>
                    <p className="mt-1 text-sm text-muted">Staff accounts and pending invitations.</p>
                </div>
                <InviteDialog />
            </div>

            {pendingInvitations.length > 0 && (
                <section className="mt-8">
                    <p className="text-xs font-semibold uppercase tracking-wider text-dim">
                        Pending invitations
                    </p>
                    <div className="mt-3 flex flex-col divide-y divide-divider rounded-[16px] border border-divider">
                        {pendingInvitations.map((invitation) => (
                            <div
                                key={invitation.id}
                                className="flex flex-wrap items-center justify-between gap-3 p-4"
                            >
                                <div className="flex items-center gap-3">
                                    <div className="flex h-9 w-9 items-center justify-center rounded-full bg-accent/10">
                                        <Mail size={15} className="text-accent" />
                                    </div>
                                    <div>
                                        <p className="text-sm font-medium text-ink">{invitation.email}</p>
                                        <p className="text-xs text-dim">
                                            {invitation.role}
                                            {invitation.inviter && ` · invited by ${invitation.inviter.name}`}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-3">
                                    <span className="inline-flex items-center gap-1 text-xs text-dim">
                                        <Clock size={12} />
                                        Expires {new Date(invitation.expires_at).toLocaleDateString()}
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (confirm(`Revoke the invitation to ${invitation.email}?`)) {
                                                router.delete(
                                                    `/portal/admin/team/invitations/${invitation.id}`,
                                                    { preserveScroll: true },
                                                );
                                            }
                                        }}
                                        className="text-xs font-medium text-dim hover:text-red-500"
                                    >
                                        Revoke
                                    </button>
                                </div>
                            </div>
                        ))}
                    </div>
                </section>
            )}

            <section className="mt-8">
                <p className="text-xs font-semibold uppercase tracking-wider text-dim">Staff</p>
                <div className="mt-3 flex flex-col divide-y divide-divider rounded-[16px] border border-divider">
                    {staff.map((member) => (
                        <StaffRow key={member.id} member={member} isSelf={member.id === authUserId} />
                    ))}
                </div>
            </section>
        </PortalLayout>
    );
}
