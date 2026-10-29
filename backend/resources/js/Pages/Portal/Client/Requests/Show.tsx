import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { REQUEST_STATUS_LABELS, REQUEST_STATUS_STYLES } from '@/lib/requestStatus';
import { type ProjectRequestItem } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export default function ClientRequestShow({ request }: { request: ProjectRequestItem }) {
    const replyForm = useForm({ body: '', project_request_id: request.id });

    function sendReply(e: FormEvent) {
        e.preventDefault();
        replyForm.post(`/portal/projects/${request.project?.slug}/messages`, {
            preserveScroll: true,
            onSuccess: () => replyForm.reset('body'),
        });
    }

    return (
        <PortalLayout>
            <Link
                href="/portal/requests"
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                All requests
            </Link>

            <div className="mt-3 flex items-center gap-3">
                <h1 className="font-display text-2xl font-semibold tracking-tight">{request.title}</h1>
                <span
                    className={`rounded-full px-2.5 py-1 text-xs font-medium ${REQUEST_STATUS_STYLES[request.status]}`}
                >
                    {REQUEST_STATUS_LABELS[request.status]}
                </span>
            </div>
            <p className="mt-1 text-sm text-muted">{request.project?.name}</p>

            <div className="neu mt-8 rounded-[16px] p-6">
                <p className="text-xs font-semibold uppercase tracking-wider text-dim">Description</p>
                <p className="mt-2 whitespace-pre-line text-sm text-ink">{request.description}</p>
            </div>

            <div className="neu mt-6 rounded-[16px] p-6">
                <p className="text-xs font-semibold uppercase tracking-wider text-dim">Conversation</p>
                {(!request.messages || request.messages.length === 0) && (
                    <p className="mt-3 text-sm text-muted">No replies yet.</p>
                )}
                <div className="mt-4 flex flex-col gap-4">
                    {request.messages?.map((message) => (
                        <div key={message.id}>
                            <p className="text-sm font-medium text-ink">
                                {message.author?.name ?? 'Someone'}
                                <span className="ml-2 font-normal text-dim">
                                    {new Date(message.created_at).toLocaleString()}
                                </span>
                            </p>
                            <p className="mt-1 text-sm text-muted">{message.body}</p>
                        </div>
                    ))}
                </div>
                <form onSubmit={sendReply} className="mt-5 flex flex-col gap-3 border-t border-divider pt-5">
                    <textarea
                        rows={3}
                        placeholder="Reply…"
                        className={`${inputClasses} resize-none`}
                        value={replyForm.data.body}
                        onChange={(e) => replyForm.setData('body', e.target.value)}
                    />
                    <div className="flex justify-end">
                        <Button type="submit" size="sm" disabled={replyForm.processing}>
                            Reply
                        </Button>
                    </div>
                </form>
            </div>
        </PortalLayout>
    );
}
