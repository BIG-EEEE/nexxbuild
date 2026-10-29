import { useForm, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

interface AdminFaq {
    id: number;
    question: string;
    answer: string;
    status: 'draft' | 'published';
    order: number;
    faqable: { id: number; name: string } | null;
}

export default function FaqsIndex({
    faqs,
    services,
}: {
    faqs: AdminFaq[];
    services: { id: number; name: string }[];
}) {
    const [editingId, setEditingId] = useState<number | null>(null);

    const { data, setData, post, put, processing, errors, reset } = useForm({
        question: '',
        answer: '',
        status: 'published' as 'draft' | 'published',
        order: 0,
        service_id: '' as number | '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        if (editingId) {
            put(`/portal/admin/website/faqs/${editingId}`, {
                onSuccess: () => {
                    reset();
                    setEditingId(null);
                },
            });
        } else {
            post('/portal/admin/website/faqs', { onSuccess: () => reset() });
        }
    }

    function edit(faq: AdminFaq) {
        setEditingId(faq.id);
        setData({
            question: faq.question,
            answer: faq.answer,
            status: faq.status,
            order: faq.order,
            service_id: faq.faqable?.id ?? '',
        });
    }

    function cancelEdit() {
        setEditingId(null);
        reset();
    }

    function destroy(faq: AdminFaq) {
        if (!confirm('Delete this FAQ?')) return;
        router.delete(`/portal/admin/website/faqs/${faq.id}`, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">FAQs</h1>
            <p className="mt-1 text-sm text-muted">
                Global FAQs show on the homepage. Scope one to a service to show it on that service page
                instead.
            </p>

            <form onSubmit={submit} className="neu mt-8 flex flex-col gap-4 rounded-[16px] p-6">
                <Field label="Question" htmlFor="faq_question" error={errors.question}>
                    <Input
                        id="faq_question"
                        className={inputClasses}
                        value={data.question}
                        onChange={(e) => setData('question', e.target.value)}
                    />
                </Field>
                <Field label="Answer" htmlFor="faq_answer" error={errors.answer}>
                    <textarea
                        id="faq_answer"
                        rows={3}
                        className={`${inputClasses} resize-none`}
                        value={data.answer}
                        onChange={(e) => setData('answer', e.target.value)}
                    />
                </Field>
                <div className="grid gap-4 sm:grid-cols-3">
                    <Field label="Scope" htmlFor="faq_service">
                        <select
                            id="faq_service"
                            className={inputClasses}
                            value={data.service_id}
                            onChange={(e) =>
                                setData('service_id', e.target.value ? Number(e.target.value) : '')
                            }
                        >
                            <option value="">Global (homepage)</option>
                            {services.map((service) => (
                                <option key={service.id} value={service.id}>
                                    {service.name}
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field label="Status" htmlFor="faq_status">
                        <select
                            id="faq_status"
                            className={inputClasses}
                            value={data.status}
                            onChange={(e) => setData('status', e.target.value as 'draft' | 'published')}
                        >
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                    </Field>
                    <Field label="Order" htmlFor="faq_order">
                        <Input
                            id="faq_order"
                            type="number"
                            className={inputClasses}
                            value={data.order}
                            onChange={(e) => setData('order', Number(e.target.value))}
                        />
                    </Field>
                </div>
                <div className="flex justify-end gap-3">
                    {editingId && (
                        <Button type="button" variant="ghost" onClick={cancelEdit}>
                            Cancel
                        </Button>
                    )}
                    <Button type="submit" disabled={processing}>
                        {editingId ? 'Save changes' : 'Add FAQ'}
                    </Button>
                </div>
            </form>

            <div className="neu mt-6 divide-y divide-divider rounded-[16px]">
                {faqs.map((faq) => (
                    <div
                        key={faq.id}
                        role="button"
                        tabIndex={0}
                        onClick={() => edit(faq)}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter' || e.key === ' ') {
                                e.preventDefault();
                                edit(faq);
                            }
                        }}
                        className="flex cursor-pointer items-start justify-between gap-4 p-5 transition-colors hover:bg-canvas"
                    >
                        <div>
                            <div className="flex items-center gap-2">
                                <p className="font-medium">{faq.question}</p>
                                <span className="rounded-full border border-divider px-2 py-0.5 text-[11px] text-dim">
                                    {faq.faqable ? faq.faqable.name : 'Global'}
                                </span>
                                <span
                                    className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${
                                        faq.status === 'published'
                                            ? 'bg-emerald-500/10 text-emerald-500'
                                            : 'bg-amber-500/10 text-amber-500'
                                    }`}
                                >
                                    {faq.status}
                                </span>
                            </div>
                            <p className="mt-1.5 max-w-xl text-sm text-muted">{faq.answer}</p>
                        </div>
                        <div className="flex shrink-0 items-center gap-3">
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    edit(faq);
                                }}
                                className="text-sm text-muted hover:text-ink"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    destroy(faq);
                                }}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label="Delete FAQ"
                            >
                                <Trash2 size={15} />
                            </button>
                        </div>
                    </div>
                ))}
            </div>
        </PortalLayout>
    );
}
