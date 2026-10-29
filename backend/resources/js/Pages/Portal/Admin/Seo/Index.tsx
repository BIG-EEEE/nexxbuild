import { Link, router, usePage } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, ExternalLink, XCircle } from 'lucide-react';
import { useState } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';

type Status = 'pass' | 'warn' | 'fail';

type Check = {
    id: string;
    group: string;
    label: string;
    status: Status;
    detail: string;
    items: { label: string; href: string }[];
};

type Summary = { pass: number; warn: number; fail: number; score: number };

const STATUS_STYLE: Record<Status, { icon: typeof CheckCircle2; className: string; label: string }> = {
    pass: { icon: CheckCircle2, className: 'bg-emerald-500/10 text-emerald-500', label: 'Good' },
    warn: { icon: AlertTriangle, className: 'bg-amber-500/10 text-amber-500', label: 'Improve' },
    fail: { icon: XCircle, className: 'bg-red-500/10 text-red-500', label: 'Fix' },
};

const QUICK_LINKS = [
    { label: 'llms.txt', href: '/llms.txt', note: 'What AI assistants read about you' },
    { label: 'robots.txt', href: '/robots.txt', note: 'Which crawlers may read the site' },
    { label: 'sitemap.xml', href: '/sitemap.xml', note: 'Every page Google should know' },
];

function isExternal(href: string) {
    return /^https?:\/\//.test(href) || /\.(txt|xml)$/.test(href);
}

/**
 * The SEO & AI-search health check (SeoAudit, ported from Afrimall). Every
 * line is computed from the live content on each visit, so fixing an item
 * and reloading shows the new result straight away.
 */
export default function SeoIndex({
    checks,
    summary,
    aiTraining,
    siteUrl,
}: {
    checks: Check[];
    summary: Summary;
    aiTraining: boolean;
    siteUrl: string;
}) {
    const { props } = usePage<{ flash?: { success?: string; error?: string } }>();
    const [saving, setSaving] = useState(false);
    const groups = [...new Set(checks.map((c) => c.group))];

    function toggleTraining() {
        setSaving(true);
        router.put(
            '/portal/admin/seo',
            { ai_training: !aiTraining },
            { preserveScroll: true, onFinish: () => setSaving(false) },
        );
    }

    const scoreTone =
        summary.score >= 90 ? 'text-emerald-500' : summary.score >= 70 ? 'text-amber-500' : 'text-red-500';

    return (
        <PortalLayout>
            <h1 className="font-display text-2xl font-semibold tracking-tight">SEO &amp; AI search</h1>
            <p className="mt-1 max-w-2xl text-sm text-muted">
                How well Google and AI assistants (ChatGPT, Perplexity, Claude, Gemini) can find, read and
                describe the studio. Checked live from your published content every time you open this page.
            </p>

            {props.flash?.success && (
                <p className="mt-4 rounded-[12px] bg-emerald-500/10 p-3 text-sm text-emerald-600">
                    {props.flash.success}
                </p>
            )}

            <div className="mt-6 grid grid-cols-1 gap-4 md:grid-cols-[220px_1fr]">
                <div className="neu flex flex-col items-center justify-center rounded-[16px] p-6 text-center">
                    <span className={`font-display text-5xl font-semibold tabular-nums ${scoreTone}`}>
                        {summary.score}
                    </span>
                    <span className="mt-1 text-xs uppercase tracking-wider text-muted">Health score</span>
                    <div className="mt-4 flex gap-3 text-xs">
                        <span className="text-emerald-500">{summary.pass} good</span>
                        <span className="text-amber-500">{summary.warn} to improve</span>
                        <span className="text-red-500">{summary.fail} to fix</span>
                    </div>
                </div>

                <div className="neu flex flex-col gap-4 rounded-[16px] p-6">
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div className="max-w-xl">
                            <h2 className="font-semibold tracking-tight">AI model-training crawlers</h2>
                            <p className="mt-1 text-sm text-muted">
                                GPTBot, ClaudeBot, Google-Extended and similar crawlers collect pages to train
                                AI models. Allowing them helps those models describe the studio accurately. AI
                                search engines that quote and link to you (ChatGPT search, Perplexity, Claude)
                                are always allowed while the site is public.
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant={aiTraining ? 'secondary' : 'primary'}
                            size="sm"
                            disabled={saving}
                            onClick={toggleTraining}
                            aria-pressed={aiTraining}
                        >
                            {aiTraining ? 'Block training crawlers' : 'Allow training crawlers'}
                        </Button>
                    </div>
                    <p className="text-sm">
                        Currently:{' '}
                        <span
                            className={
                                aiTraining ? 'font-medium text-emerald-500' : 'font-medium text-amber-500'
                            }
                        >
                            {aiTraining ? 'allowed' : 'blocked'}
                        </span>
                    </p>
                    <div className="flex flex-wrap gap-2 border-t border-divider pt-4">
                        {QUICK_LINKS.map((link) => (
                            <a
                                key={link.href}
                                href={link.href}
                                target="_blank"
                                rel="noopener noreferrer"
                                title={link.note}
                                className="inline-flex items-center gap-1.5 rounded-full border border-divider px-3 py-1.5 font-mono text-xs text-muted transition-colors hover:text-ink"
                            >
                                {link.label}
                                <ExternalLink size={12} />
                            </a>
                        ))}
                        <a
                            href={`https://search.google.com/test/rich-results?url=${encodeURIComponent(siteUrl + '/')}`}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-1.5 rounded-full border border-divider px-3 py-1.5 text-xs text-muted transition-colors hover:text-ink"
                        >
                            Test structured data
                            <ExternalLink size={12} />
                        </a>
                    </div>
                </div>
            </div>

            {groups.map((group) => (
                <section key={group} className="mt-8">
                    <h2 className="font-mono text-xs uppercase tracking-wider text-muted">{group}</h2>
                    <ul className="mt-3 flex flex-col gap-3">
                        {checks
                            .filter((check) => check.group === group)
                            .map((check) => {
                                const style = STATUS_STYLE[check.status];
                                const Icon = style.icon;
                                return (
                                    <li key={check.id} className="neu rounded-[16px] p-5">
                                        <div className="flex flex-wrap items-center gap-3">
                                            <span
                                                className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ${style.className}`}
                                            >
                                                <Icon size={12} />
                                                {style.label}
                                            </span>
                                            <h3 className="font-medium tracking-tight">{check.label}</h3>
                                        </div>
                                        <p className="mt-2 text-sm leading-relaxed text-muted">
                                            {check.detail}
                                        </p>
                                        {check.items.length > 0 && (
                                            <ul className="mt-3 flex flex-wrap gap-2">
                                                {check.items.slice(0, 12).map((item) =>
                                                    isExternal(item.href) ? (
                                                        <li key={item.href + item.label}>
                                                            <a
                                                                href={item.href}
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                className="inline-flex items-center gap-1 rounded-full border border-divider px-3 py-1 text-xs text-ink transition-colors hover:border-accent"
                                                            >
                                                                {item.label}
                                                                <ExternalLink size={11} />
                                                            </a>
                                                        </li>
                                                    ) : (
                                                        <li key={item.href + item.label}>
                                                            <Link
                                                                href={item.href}
                                                                className="inline-flex rounded-full border border-divider px-3 py-1 text-xs text-ink transition-colors hover:border-accent"
                                                            >
                                                                {item.label}
                                                            </Link>
                                                        </li>
                                                    ),
                                                )}
                                                {check.items.length > 12 && (
                                                    <li className="px-1 py-1 text-xs text-muted">
                                                        and {check.items.length - 12} more
                                                    </li>
                                                )}
                                            </ul>
                                        )}
                                    </li>
                                );
                            })}
                    </ul>
                </section>
            ))}
        </PortalLayout>
    );
}
