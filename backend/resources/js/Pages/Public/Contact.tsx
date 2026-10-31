import { router, useForm, usePage } from '@inertiajs/react';
import { Mail, MapPin, MessageSquare, SearchCheck, FileText } from 'lucide-react';
import { siWhatsapp } from 'simple-icons';
import { useRef, useState, type FormEvent } from 'react';
import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Reveal } from '@/components/marketing/Reveal';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { type Service, type SiteSetting } from '@/types/models';
import { useRecaptcha, type RecaptchaConfig } from '@/lib/useRecaptcha';

function WhatsAppIcon({ size = 18 }: { size?: number }) {
    return (
        <svg viewBox="0 0 24 24" fill="currentColor" width={size} height={size} aria-hidden="true">
            <path d={siWhatsapp.path} />
        </svg>
    );
}

/**
 * Built from SiteSetting, not hardcoded (M6 §6/§16) — any field left blank
 * in Settings simply doesn't render a card, rather than showing a fake
 * placeholder value.
 */
function useContactInfo() {
    const { siteSettings } = usePage<{ siteSettings: SiteSetting }>().props;

    return [
        siteSettings.contact_email
            ? {
                  icon: Mail,
                  label: 'Email',
                  value: siteSettings.contact_email,
                  href: `mailto:${siteSettings.contact_email}`,
              }
            : null,
        siteSettings.contact_whatsapp
            ? {
                  icon: WhatsAppIcon,
                  label: 'WhatsApp',
                  value: siteSettings.contact_whatsapp,
                  href: `https://wa.me/${siteSettings.contact_whatsapp.replace(/[^\d]/g, '')}`,
              }
            : null,
        siteSettings.contact_location
            ? { icon: MapPin, label: 'Location', value: siteSettings.contact_location }
            : null,
    ].filter((item): item is NonNullable<typeof item> => item !== null);
}

// What actually happens after a submit — no promised turnaround time, since
// none is guaranteed (M5 §26: no fabricated response-time promises).
const NEXT_STEPS = [
    {
        icon: MessageSquare,
        title: 'You tell us what you need',
        description: 'The form above — project type, rough scope, anything you already know.',
    },
    {
        icon: SearchCheck,
        title: 'We read it and reply personally',
        description: 'Emmanuel reads every message himself — no sales team, no auto-responder chain.',
    },
    {
        icon: FileText,
        title: 'If it fits, we scope it together',
        description: 'An honest read on feasibility, direction, and what the project actually needs.',
    },
];

const inputClasses =
    'input-inset h-auto w-full rounded-[14px] border border-divider bg-canvas px-4 py-3.5 text-[15px] text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

// City-level embed, not a specific street pin — KMD doesn't have a public
// office address to point at, and a precise-looking pin for an
// unverified location would be worse than an honest city view.
const MAP_SRC =
    'https://www.openstreetmap.org/export/embed.html?bbox=-0.3193%2C5.5200%2C-0.1193%2C5.6600&layer=mapnik&marker=5.6037%2C-0.1870';

type SelectedPlan = { id: number; name: string; slug: string } | null;

export default function Contact({
    services,
    selectedPlan,
    recaptcha,
}: {
    services: Pick<Service, 'id' | 'slug' | 'name'>[];
    selectedPlan: SelectedPlan;
    recaptcha: RecaptchaConfig;
}) {
    const { siteSettings } = usePage<{ siteSettings: SiteSetting }>().props;
    const info = useContactInfo();
    const [planNoticeVisible, setPlanNoticeVisible] = useState(selectedPlan !== null);
    const recaptchaContainer = useRef<HTMLDivElement>(null);
    const { getToken } = useRecaptcha(recaptcha, recaptchaContainer, 'contact');
    const { data, setData, errors, reset, clearErrors, setError } = useForm({
        name: '',
        email: '',
        company: '',
        service: '',
        pricing_plan_id: selectedPlan?.id ?? null,
        message: '',
        // Honeypot: real visitors never see or fill this field. A bot that
        // fills every input on the page trips it; the request is rejected
        // server-side without the visitor ever knowing it exists.
        website: '',
    });
    const [submitting, setSubmitting] = useState(false);
    const [wasSuccessful, setWasSuccessful] = useState(false);

    async function submit(e: FormEvent) {
        e.preventDefault();
        setSubmitting(true);
        clearErrors();
        const token = await getToken();

        // router.post() directly, with the token merged in explicitly —
        // useForm's own post() would send its state as of the last
        // render, which can't include a token that was only just
        // resolved from an async reCAPTCHA call in this same handler.
        router.post(
            '/contact',
            { ...data, recaptcha_token: token },
            {
                preserveScroll: true,
                onSuccess: () => {
                    reset('message');
                    setWasSuccessful(true);
                },
                onError: (errs) =>
                    Object.entries(errs).forEach(([key, message]) =>
                        setError(key as keyof typeof data, message),
                    ),
                onFinish: () => setSubmitting(false),
            },
        );
    }

    return (
        <PublicLayout>
            <Seo
                title="Contact"
                description="Start a project with Kwesi Moore Digital — WordPress, ecommerce, custom software, and AI systems."
                path="/contact"
            />

            <section className="mx-auto w-full px-5 pb-8 pt-16 text-center sm:px-6 lg:max-w-[85vw] lg:pt-24">
                <Reveal className="flex justify-center">
                    <span className="neu-subtle inline-flex items-center gap-2.5 rounded-full bg-canvas py-1 pl-1.5 pr-4">
                        <span className="neu-subtle inline-flex items-center gap-1.5 rounded-full bg-canvas px-2.5 py-1 text-xs font-medium text-accent">
                            <span className="relative flex h-2 w-2">
                                <span className="absolute inline-flex h-full w-full animate-ping rounded-full bg-accent opacity-75 motion-reduce:animate-none" />
                                <span className="relative inline-flex h-2 w-2 rounded-full bg-accent" />
                            </span>
                            {siteSettings.contact_availability_text || 'Get in touch'}
                        </span>
                        <span className="hidden text-xs font-medium text-ink sm:inline">
                            Get in touch with the studio
                        </span>
                    </span>
                </Reveal>

                <Reveal delay={80}>
                    <h1 className="mt-6 font-display text-4xl font-semibold tracking-tight sm:text-5xl">
                        We&apos;d love to hear from you.
                    </h1>
                </Reveal>

                <Reveal delay={140}>
                    <p className="mx-auto mt-5 max-w-lg text-lg leading-relaxed text-muted">
                        Tell us what you&apos;re building. We read every message ourselves and reply with an
                        honest read on scope and fit — not a sales pitch.
                    </p>
                </Reveal>
            </section>

            <section className="mx-auto w-full px-5 pb-20 sm:px-6 lg:max-w-[85vw]">
                <Reveal delay={180}>
                    <div
                        className={`neu grid grid-cols-1 gap-6 rounded-[20px] bg-surface px-7 py-7 sm:px-8 ${
                            info.length >= 3 ? 'sm:grid-cols-3' : info.length === 2 ? 'sm:grid-cols-2' : ''
                        }`}
                    >
                        {info.map((item) => {
                            const Icon = item.icon;
                            const external = item.href?.startsWith('http');
                            const content = (
                                <>
                                    <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-accent/10 text-accent">
                                        <Icon size={18} />
                                    </span>
                                    <span className="min-w-0">
                                        <span className="block text-sm font-medium text-ink">
                                            {item.label}
                                        </span>
                                        <span className="mt-0.5 block break-words text-sm text-muted">
                                            {item.value}
                                        </span>
                                    </span>
                                </>
                            );
                            return item.href ? (
                                <a
                                    key={item.label}
                                    href={item.href}
                                    target={external ? '_blank' : undefined}
                                    rel={external ? 'noopener noreferrer' : undefined}
                                    className="flex min-w-0 items-start gap-4"
                                >
                                    {content}
                                </a>
                            ) : (
                                <div key={item.label} className="flex min-w-0 items-start gap-4">
                                    {content}
                                </div>
                            );
                        })}
                    </div>
                </Reveal>

                <Reveal delay={210}>
                    <div className="mt-6 overflow-hidden rounded-[16px] border border-divider">
                        <iframe
                            src={MAP_SRC}
                            className="block h-[220px] w-full grayscale"
                            style={{ border: 0 }}
                            loading="lazy"
                            title="Accra, Ghana"
                        />
                    </div>
                </Reveal>

                <div className="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-3">
                    {NEXT_STEPS.map((step, i) => {
                        const Icon = step.icon;
                        return (
                            <Reveal key={step.title} delay={220 + i * 40}>
                                <div className="flex h-full flex-col">
                                    <span className="flex h-10 w-10 items-center justify-center rounded-[10px] bg-accent/10 text-accent">
                                        <Icon size={18} />
                                    </span>
                                    <p className="mt-4 text-sm font-semibold tracking-tight">{step.title}</p>
                                    <p className="mt-1.5 text-sm leading-relaxed text-muted">
                                        {step.description}
                                    </p>
                                </div>
                            </Reveal>
                        );
                    })}
                </div>

                <Reveal delay={240}>
                    {wasSuccessful ? (
                        <div className="neu mt-10 rounded-[24px] bg-surface px-8 py-10 text-center md:px-10">
                            <p className="font-display text-2xl font-semibold tracking-tight">
                                Message sent.
                            </p>
                            <p className="mt-3 text-muted">
                                Thanks — Emmanuel reads every message personally and will reply by email. No
                                account, no newsletter, just a reply.
                            </p>
                        </div>
                    ) : (
                        <form
                            onSubmit={submit}
                            className="neu mt-10 rounded-[24px] bg-surface px-6 py-8 sm:px-8 md:px-10 md:py-10"
                        >
                            <div className="flex flex-col gap-6">
                                {selectedPlan && planNoticeVisible && (
                                    <div className="flex items-center justify-between gap-3 rounded-[14px] border border-accent/30 bg-accent/5 px-4 py-3">
                                        <p className="text-sm text-ink">
                                            Inquiring about{' '}
                                            <span className="font-medium">{selectedPlan.name}</span>
                                        </p>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setData('pricing_plan_id', null);
                                                setPlanNoticeVisible(false);
                                            }}
                                            className="text-xs text-dim hover:text-ink"
                                        >
                                            Remove
                                        </button>
                                    </div>
                                )}
                                <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                    <Field label="Your Name" htmlFor="name" error={errors.name}>
                                        <Input
                                            id="name"
                                            autoComplete="name"
                                            placeholder="Jane Cooper"
                                            className={inputClasses}
                                            value={data.name}
                                            onChange={(e) => setData('name', e.target.value)}
                                        />
                                    </Field>
                                    <Field label="Your Email" htmlFor="email" error={errors.email}>
                                        <Input
                                            id="email"
                                            type="email"
                                            autoComplete="email"
                                            placeholder="jane@company.com"
                                            className={inputClasses}
                                            value={data.email}
                                            onChange={(e) => setData('email', e.target.value)}
                                        />
                                    </Field>
                                </div>

                                <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                    <Field
                                        label="Company (optional)"
                                        htmlFor="company"
                                        error={errors.company}
                                    >
                                        <Input
                                            id="company"
                                            autoComplete="organization"
                                            placeholder="Your company"
                                            className={inputClasses}
                                            value={data.company}
                                            onChange={(e) => setData('company', e.target.value)}
                                        />
                                    </Field>
                                    <Field label="What do you need?" htmlFor="service" error={errors.service}>
                                        <select
                                            id="service"
                                            value={data.service}
                                            onChange={(e) => setData('service', e.target.value)}
                                            className={inputClasses}
                                        >
                                            <option value="">Select a service</option>
                                            {services.map((service) => (
                                                <option key={service.id} value={service.name}>
                                                    {service.name}
                                                </option>
                                            ))}
                                            <option value="Not sure yet">Not sure yet</option>
                                        </select>
                                    </Field>
                                </div>

                                <Field label="Message" htmlFor="message" error={errors.message}>
                                    <textarea
                                        id="message"
                                        rows={6}
                                        value={data.message}
                                        onChange={(e) => setData('message', e.target.value)}
                                        className={`${inputClasses} resize-none`}
                                        placeholder="Tell us a bit about your project and what you're looking for…"
                                    />
                                </Field>

                                {/* Honeypot — hidden from sighted and screen-reader users alike. */}
                                <div className="hidden" aria-hidden="true">
                                    <label htmlFor="website">Website</label>
                                    <input
                                        id="website"
                                        type="text"
                                        tabIndex={-1}
                                        autoComplete="off"
                                        value={data.website}
                                        onChange={(e) => setData('website', e.target.value)}
                                    />
                                </div>

                                {recaptcha.enabled && recaptcha.mode === 'v2' && (
                                    <div ref={recaptchaContainer} />
                                )}

                                <div className="flex flex-col items-start justify-between gap-4 pt-2 sm:flex-row sm:items-center">
                                    <p className="text-[13px] text-dim">
                                        We read every message ourselves — no forms into the void.
                                    </p>
                                    <Button
                                        type="submit"
                                        disabled={submitting}
                                        size="lg"
                                        className="w-full justify-center sm:w-auto"
                                    >
                                        {submitting ? 'Sending…' : 'Send message'}
                                    </Button>
                                </div>
                            </div>
                        </form>
                    )}
                </Reveal>
            </section>
        </PublicLayout>
    );
}
