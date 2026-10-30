import { Link, router, usePage } from '@inertiajs/react';
import { ExternalLink, FileText, Send } from 'lucide-react';
import { useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';

type DocumentInfo = { slug: string; title: string; blurb: string };

export default function Documents({
    documents,
    styles,
    defaultStyle,
    sendTo,
}: {
    documents: DocumentInfo[];
    styles: string[];
    defaultStyle: string;
    sendTo: string;
}) {
    const { props } = usePage<{ flash?: { success?: string; error?: string } }>();
    const [style, setStyle] = useState(defaultStyle);
    const [sending, setSending] = useState<string | null>(null);

    const base = '/portal/admin/communications/documents';

    function sendSample(slug: string) {
        setSending(slug);
        router.post(`${base}/${slug}/test?style=${style}`, {}, { preserveScroll: true, onFinish: () => setSending(null) });
    }

    return (
        <PortalLayout>
            <Link href="/portal/admin/communications" className="text-sm text-muted hover:text-ink">
                ← Communications
            </Link>
            <h1 className="mt-2 font-display text-2xl font-semibold tracking-tight">Documents</h1>
            <p className="mt-1 max-w-2xl text-sm text-muted">
                Order confirmation, invoice and receipt, as an email and as a PDF. These previews use made-up sample
                data and each says SAMPLE; nothing here reads a real order. The same templates will be used when real
                documents are wired in.
            </p>

            {props.flash?.success && (
                <p className="mt-4 rounded-[12px] bg-emerald-500/10 p-3 text-sm text-emerald-600">{props.flash.success}</p>
            )}
            {props.flash?.error && (
                <p className="mt-4 rounded-[12px] bg-red-500/10 p-3 text-sm text-red-600">{props.flash.error}</p>
            )}

            <fieldset className="mt-6 flex items-center gap-4">
                <legend className="sr-only">Look</legend>
                <span className="text-sm text-muted">Look</span>
                {styles.map((s) => (
                    <label key={s} className="flex items-center gap-2 text-sm text-ink capitalize">
                        <input type="radio" name="style" value={s} checked={style === s} onChange={() => setStyle(s)} />
                        {s}
                        {s === defaultStyle ? <span className="text-xs text-dim normal-case">(in use)</span> : null}
                    </label>
                ))}
            </fieldset>

            <div className="mt-6 grid gap-6 lg:grid-cols-3">
                {documents.map((d) => (
                    <section key={d.slug} className="neu flex flex-col gap-4 rounded-[16px] p-5">
                        <div>
                            <h2 className="flex items-center gap-2 font-display text-lg font-semibold">
                                <FileText size={18} className="text-accent" /> {d.title}
                            </h2>
                            <p className="mt-1 text-sm text-muted">{d.blurb}</p>
                        </div>

                        <iframe
                            key={`${d.slug}-${style}`}
                            title={`${d.title} email preview`}
                            src={`${base}/${d.slug}/email?style=${style}`}
                            sandbox=""
                            className="h-[420px] w-full rounded-[10px] border border-divider bg-white"
                        />

                        <div className="flex flex-wrap gap-2 text-sm">
                            <a
                                href={`${base}/${d.slug}/email?style=${style}`}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center gap-1.5 rounded-[10px] border border-divider px-3 py-2 hover:bg-hover"
                            >
                                <ExternalLink size={14} /> Email
                            </a>
                            <a
                                href={`${base}/${d.slug}/pdf?style=${style}`}
                                target="_blank"
                                rel="noreferrer"
                                className="inline-flex items-center gap-1.5 rounded-[10px] border border-divider px-3 py-2 hover:bg-hover"
                            >
                                <ExternalLink size={14} /> PDF
                            </a>
                            <button
                                type="button"
                                disabled={sending !== null}
                                onClick={() => sendSample(d.slug)}
                                className="inline-flex items-center gap-1.5 rounded-[10px] bg-accent px-3 py-2 font-medium text-accent-ink disabled:opacity-60"
                            >
                                <Send size={14} /> {sending === d.slug ? 'Sending…' : 'Send to me'}
                            </button>
                        </div>
                    </section>
                ))}
            </div>
            <p className="mt-4 text-xs text-dim">“Send to me” mails the sample, with its PDF, to {sendTo}.</p>
        </PortalLayout>
    );
}
