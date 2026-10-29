import { Head, router, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

type Rule = { id: number; from_path: string; to_path: string; status_code: number; is_active: boolean };

export default function RedirectsIndex({ redirects }: { redirects: Rule[] }) {
    const { data, setData, post, processing, errors, reset } = useForm({ from_path: '', to_path: '' });

    function submit(e: FormEvent) {
        e.preventDefault();
        post('/portal/admin/redirects', { preserveScroll: true, onSuccess: () => reset() });
    }

    function toggle(rule: Rule) {
        router.put(
            `/portal/admin/redirects/${rule.id}`,
            { is_active: !rule.is_active },
            { preserveScroll: true },
        );
    }

    function destroy(rule: Rule) {
        if (!confirm(`Remove the redirect from ${rule.from_path}?`)) return;
        router.delete(`/portal/admin/redirects/${rule.id}`, { preserveScroll: true });
    }

    return (
        <PortalLayout>
            <Head title="Redirects" />
            <h1 className="font-display text-2xl font-semibold tracking-tight">Redirects</h1>
            <p className="mt-1 max-w-2xl text-sm text-muted">
                Send an old address to a new one so links and search results keep working. Changing the
                address of a published service or project adds one here automatically. Only addresses on this
                website are allowed, and a redirect that would loop is refused.
            </p>

            <form
                onSubmit={submit}
                className="neu mt-8 grid gap-4 rounded-[16px] p-6 sm:grid-cols-[1fr_1fr_auto] sm:items-start"
            >
                <Field label="From (old address)" htmlFor="from_path" error={errors.from_path}>
                    <Input
                        id="from_path"
                        className={inputClasses}
                        value={data.from_path}
                        onChange={(e) => setData('from_path', e.target.value)}
                        placeholder="/services/old-name"
                    />
                </Field>
                <Field label="To (new address)" htmlFor="to_path" error={errors.to_path}>
                    <Input
                        id="to_path"
                        className={inputClasses}
                        value={data.to_path}
                        onChange={(e) => setData('to_path', e.target.value)}
                        placeholder="/services/new-name"
                    />
                </Field>
                <div className="sm:pt-[26px]">
                    <Button type="submit" disabled={processing} className="w-full justify-center">
                        Add redirect
                    </Button>
                </div>
            </form>

            <div className="neu mt-6 divide-y divide-divider rounded-[16px]">
                {redirects.length === 0 && <p className="p-6 text-sm text-muted">No redirects yet.</p>}
                {redirects.map((rule) => (
                    <div key={rule.id} className="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div className="min-w-0">
                            <p className="truncate font-mono text-sm text-ink">
                                {rule.from_path} <span className="text-dim">→</span> {rule.to_path}
                            </p>
                            <p className="mt-0.5 text-xs text-dim">
                                {rule.status_code === 301 ? 'Permanent (301)' : `Code ${rule.status_code}`}
                                {rule.is_active ? '' : ' · switched off'}
                            </p>
                        </div>
                        <div className="flex items-center gap-2">
                            <button
                                type="button"
                                onClick={() => toggle(rule)}
                                className="rounded-full border border-divider px-3 py-1 text-xs text-dim hover:text-ink"
                            >
                                {rule.is_active ? 'Switch off' : 'Switch on'}
                            </button>
                            <button
                                type="button"
                                onClick={() => destroy(rule)}
                                className="flex h-8 w-8 items-center justify-center rounded-full text-dim hover:bg-canvas hover:text-red-500"
                                aria-label={`Remove redirect from ${rule.from_path}`}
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
