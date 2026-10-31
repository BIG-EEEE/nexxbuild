import { useForm, router } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

interface AdminTestimonial {
    id: number;
    author: string;
    role: string | null;
    company: string | null;
    quote: string;
    rating: number | null;
    is_featured: boolean;
    status: 'draft' | 'published';
    testimonial_subject: { id: number; name: string } | null;
    testimonial_subject_type: string | null;
}

type SubjectType = 'none' | 'service' | 'project';

export default function TestimonialsIndex({
    testimonials,
    services,
    projects,
}: {
    testimonials: AdminTestimonial[];
    services: { id: number; name: string }[];
    projects: { id: number; name: string }[];
}) {
    const [editingId, setEditingId] = useState<number | null>(null);
    const [subjectType, setSubjectType] = useState<SubjectType>('none');

    const { data, setData, post, put, processing, errors, reset } = useForm({
        author: '',
        role: '',
        company: '',
        quote: '',
        rating: 5,
        is_featured: false,
        status: 'draft' as 'draft' | 'published',
        service_id: '' as number | '',
        project_id: '' as number | '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        if (editingId) {
            put(`/portal/admin/website/testimonials/${editingId}`, {
                onSuccess: () => {
                    reset();
                    setEditingId(null);
                    setSubjectType('none');
                },
            });
        } else {
            post('/portal/admin/website/testimonials', {
                onSuccess: () => {
                    reset();
                    setSubjectType('none');
                },
            });
        }
    }

    function edit(testimonial: AdminTestimonial) {
        setEditingId(testimonial.id);
        const isProject = testimonial.testimonial_subject_type === 'App\\Models\\Project';
        setSubjectType(testimonial.testimonial_subject ? (isProject ? 'project' : 'service') : 'none');
        setData({
            author: testimonial.author,
            role: testimonial.role ?? '',
            company: testimonial.company ?? '',
            quote: testimonial.quote,
            rating: testimonial.rating ?? 5,
            is_featured: testimonial.is_featured,
            status: testimonial.status,
            service_id: !isProject ? (testimonial.testimonial_subject?.id ?? '') : '',
            project_id: isProject ? (testimonial.testimonial_subject?.id ?? '') : '',
        });
    }

    function cancelEdit() {
        setEditingId(null);
        setSubjectType('none');
        reset();
    }

    function destroy(testimonial: AdminTestimonial) {
        if (!confirm(`Delete the testimonial from "${testimonial.author}"?`)) return;
        router.delete(`/portal/admin/website/testimonials/${testimonial.id}`, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">Testimonials</h1>
            <p className="mt-1 text-sm text-muted">
                Only published + featured testimonials show on the homepage. Real quotes only — the public
                site hides this section entirely when there are none.
            </p>

            <form onSubmit={submit} className="neu mt-8 flex flex-col gap-4 rounded-[16px] p-6">
                <div className="grid gap-4 sm:grid-cols-3">
                    <Field label="Author" htmlFor="t_author" error={errors.author}>
                        <Input
                            id="t_author"
                            className={inputClasses}
                            value={data.author}
                            onChange={(e) => setData('author', e.target.value)}
                        />
                    </Field>
                    <Field label="Role" htmlFor="t_role" error={errors.role}>
                        <Input
                            id="t_role"
                            className={inputClasses}
                            value={data.role}
                            onChange={(e) => setData('role', e.target.value)}
                        />
                    </Field>
                    <Field label="Company" htmlFor="t_company" error={errors.company}>
                        <Input
                            id="t_company"
                            className={inputClasses}
                            value={data.company}
                            onChange={(e) => setData('company', e.target.value)}
                        />
                    </Field>
                </div>
                <Field label="Quote" htmlFor="t_quote" error={errors.quote}>
                    <textarea
                        id="t_quote"
                        rows={3}
                        className={`${inputClasses} resize-none`}
                        value={data.quote}
                        onChange={(e) => setData('quote', e.target.value)}
                    />
                </Field>
                <div className="grid gap-4 sm:grid-cols-4">
                    <Field label="Rating (1-5)" htmlFor="t_rating">
                        <Input
                            id="t_rating"
                            type="number"
                            min={1}
                            max={5}
                            className={inputClasses}
                            value={data.rating}
                            onChange={(e) => setData('rating', Number(e.target.value))}
                        />
                    </Field>
                    <Field label="Attach to" htmlFor="t_subject_type">
                        <select
                            id="t_subject_type"
                            className={inputClasses}
                            value={subjectType}
                            onChange={(e) => {
                                const next = e.target.value as SubjectType;
                                setSubjectType(next);
                                setData({ ...data, service_id: '', project_id: '' });
                            }}
                        >
                            <option value="none">Nothing</option>
                            <option value="service">A service</option>
                            <option value="project">A project</option>
                        </select>
                    </Field>
                    {subjectType === 'service' && (
                        <Field label="Service" htmlFor="t_service">
                            <select
                                id="t_service"
                                className={inputClasses}
                                value={data.service_id}
                                onChange={(e) =>
                                    setData('service_id', e.target.value ? Number(e.target.value) : '')
                                }
                            >
                                <option value="">Select a service</option>
                                {services.map((service) => (
                                    <option key={service.id} value={service.id}>
                                        {service.name}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    )}
                    {subjectType === 'project' && (
                        <Field label="Project" htmlFor="t_project">
                            <select
                                id="t_project"
                                className={inputClasses}
                                value={data.project_id}
                                onChange={(e) =>
                                    setData('project_id', e.target.value ? Number(e.target.value) : '')
                                }
                            >
                                <option value="">Select a project</option>
                                {projects.map((project) => (
                                    <option key={project.id} value={project.id}>
                                        {project.name}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    )}
                    <Field label="Status" htmlFor="t_status">
                        <select
                            id="t_status"
                            className={inputClasses}
                            value={data.status}
                            onChange={(e) => setData('status', e.target.value as 'draft' | 'published')}
                        >
                            <option value="draft">Draft</option>
                            <option value="published">Published</option>
                        </select>
                    </Field>
                    <label className="flex items-end gap-2 pb-2.5 text-sm text-ink">
                        <input
                            type="checkbox"
                            checked={data.is_featured}
                            onChange={(e) => setData('is_featured', e.target.checked)}
                        />
                        Featured on homepage
                    </label>
                </div>
                <div className="flex justify-end gap-3">
                    {editingId && (
                        <Button type="button" variant="ghost" onClick={cancelEdit}>
                            Cancel
                        </Button>
                    )}
                    <Button type="submit" disabled={processing}>
                        {editingId ? 'Save changes' : 'Add testimonial'}
                    </Button>
                </div>
            </form>

            <div className="neu mt-6 divide-y divide-divider rounded-[16px]">
                {testimonials.length === 0 && <p className="p-6 text-sm text-muted">No testimonials yet.</p>}
                {testimonials.map((testimonial) => (
                    <div
                        key={testimonial.id}
                        role="button"
                        tabIndex={0}
                        onClick={() => edit(testimonial)}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter' || e.key === ' ') {
                                e.preventDefault();
                                edit(testimonial);
                            }
                        }}
                        className="flex cursor-pointer items-start justify-between gap-4 p-5 transition-colors hover:bg-canvas"
                    >
                        <div>
                            <div className="flex items-center gap-2">
                                <p className="font-medium">{testimonial.author}</p>
                                {testimonial.testimonial_subject && (
                                    <span className="rounded-full border border-divider px-2 py-0.5 text-[11px] text-dim">
                                        {testimonial.testimonial_subject.name}
                                    </span>
                                )}
                                {testimonial.is_featured && (
                                    <span className="rounded-full bg-accent/10 px-2 py-0.5 text-[11px] text-accent">
                                        Featured
                                    </span>
                                )}
                                <span
                                    className={`rounded-full px-2 py-0.5 text-[11px] font-medium ${
                                        testimonial.status === 'published'
                                            ? 'bg-emerald-500/10 text-emerald-500'
                                            : 'bg-amber-500/10 text-amber-500'
                                    }`}
                                >
                                    {testimonial.status}
                                </span>
                            </div>
                            <p className="mt-1.5 max-w-xl text-sm text-muted">
                                &ldquo;{testimonial.quote}&rdquo;
                            </p>
                        </div>
                        <div className="flex shrink-0 items-center gap-3">
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    edit(testimonial);
                                }}
                                className="text-sm text-muted hover:text-ink"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.stopPropagation();
                                    destroy(testimonial);
                                }}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label="Delete testimonial"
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
