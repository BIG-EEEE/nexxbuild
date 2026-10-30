import { Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { type FormEvent } from 'react';
import PortalLayout from '@/Layouts/PortalLayout';
import { Button } from '@/components/ui/button';
import { Field } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { MediaPicker } from '@/components/media/MediaPicker';
import { type SiteSetting } from '@/types/models';

const inputClasses =
    'input-inset h-auto w-full rounded-[12px] border border-divider bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-dim transition-colors focus-visible:border-accent';

export default function SettingsEdit({ settings }: { settings: SiteSetting }) {
    const headless = usePage<{ headless?: boolean }>().props.headless ?? false;
    const { data, setData, put, processing, errors } = useForm({
        brand_name: settings.brand_name,
        short_name: settings.short_name,
        logo_path: settings.logo_path ?? '',
        dark_logo_path: settings.dark_logo_path ?? '',
        mark_path: settings.mark_path ?? '',
        dark_mark_path: settings.dark_mark_path ?? '',
        favicon_path: settings.favicon_path ?? '',
        accent_color: settings.accent_color,
        default_theme: settings.default_theme,
        allow_theme_toggle: settings.allow_theme_toggle,
        footer_text: settings.footer_text ?? '',
        footer_copyright: settings.footer_copyright ?? '',
        contact_email: settings.contact_email ?? '',
        contact_phone: settings.contact_phone ?? '',
        contact_whatsapp: settings.contact_whatsapp ?? '',
        contact_location: settings.contact_location ?? '',
        contact_availability_text: settings.contact_availability_text ?? '',
        seo_default_title: settings.seo_default_title ?? '',
        seo_default_description: settings.seo_default_description ?? '',
        seo_default_og_image: settings.seo_default_og_image ?? '',
        seo_robots_default: settings.seo_robots_default,
        coming_soon_enabled: settings.coming_soon_enabled,
        coming_soon_headline: settings.coming_soon_headline ?? '',
        coming_soon_message: settings.coming_soon_message ?? '',
        coming_soon_launch_at: settings.coming_soon_launch_at ?? '',
        coming_soon_cta_label: settings.coming_soon_cta_label ?? '',
        coming_soon_cta_url: settings.coming_soon_cta_url ?? '',
        ga4_enabled: settings.ga4_enabled,
        ga4_measurement_id: settings.ga4_measurement_id ?? '',
    });

    function submit(e: FormEvent) {
        e.preventDefault();
        put('/portal/admin/settings');
    }

    return (
        <PortalLayout>
            <Link
                href={headless ? '/portal' : '/portal/admin/website-manager'}
                className="inline-flex items-center gap-1.5 text-sm text-muted hover:text-ink"
            >
                <ArrowLeft size={14} />
                {headless ? 'Dashboard' : 'Website Manager'}
            </Link>

            <div className="mt-3 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 className="font-display text-2xl font-semibold tracking-tight">Site settings</h1>
                    <p className="mt-1 text-sm text-muted">
                        Brand identity, contact defaults, and SEO fallbacks used across the whole site.
                    </p>
                </div>
                <Button type="submit" form="settings-form" disabled={processing}>
                    Save settings
                </Button>
            </div>

            <form id="settings-form" onSubmit={submit} className="mt-8">
                <Tabs defaultValue="brand">
                    <TabsList>
                        <TabsTrigger value="brand">Brand</TabsTrigger>
                        <TabsTrigger value="contact">Contact</TabsTrigger>
                        <TabsTrigger value="seo">SEO defaults</TabsTrigger>
                        <TabsTrigger value="coming-soon">Coming soon</TabsTrigger>
                        <TabsTrigger value="analytics">Analytics</TabsTrigger>
                    </TabsList>

                    <TabsContent value="brand">
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_380px] lg:items-start">
                            <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <Field label="Brand name" htmlFor="brand_name" error={errors.brand_name}>
                                        <Input
                                            id="brand_name"
                                            className={inputClasses}
                                            value={data.brand_name}
                                            onChange={(e) => setData('brand_name', e.target.value)}
                                        />
                                    </Field>
                                    <Field label="Short name" htmlFor="short_name" error={errors.short_name}>
                                        <Input
                                            id="short_name"
                                            className={inputClasses}
                                            value={data.short_name}
                                            onChange={(e) => setData('short_name', e.target.value)}
                                        />
                                        <p className="mt-1.5 text-xs text-dim">
                                            Used in tight spaces — the mobile header, browser tab.
                                        </p>
                                    </Field>
                                </div>

                                <Field
                                    label="Footer description"
                                    htmlFor="footer_text"
                                    error={errors.footer_text}
                                >
                                    <textarea
                                        id="footer_text"
                                        rows={3}
                                        value={data.footer_text}
                                        onChange={(e) => setData('footer_text', e.target.value)}
                                        className={`${inputClasses} resize-none`}
                                    />
                                </Field>
                                <Field
                                    label="Copyright line (optional override)"
                                    htmlFor="footer_copyright"
                                    error={errors.footer_copyright}
                                >
                                    <Input
                                        id="footer_copyright"
                                        className={inputClasses}
                                        value={data.footer_copyright}
                                        onChange={(e) => setData('footer_copyright', e.target.value)}
                                        placeholder={`${data.brand_name}. All rights reserved.`}
                                    />
                                </Field>
                            </div>

                            <aside className="neu flex flex-col gap-5 rounded-[16px] p-7 lg:sticky lg:top-6">
                                <MediaPicker
                                    label="Logo (for light pages)"
                                    value={data.logo_path}
                                    onChange={(path) => setData('logo_path', path)}
                                    error={errors.logo_path}
                                />
                                <MediaPicker
                                    label="Logo (for dark pages)"
                                    value={data.dark_logo_path}
                                    onChange={(path) => setData('dark_logo_path', path)}
                                    error={errors.dark_logo_path}
                                />
                                <MediaPicker
                                    label="Small icon (for light pages)"
                                    value={data.mark_path}
                                    onChange={(path) => setData('mark_path', path)}
                                    error={errors.mark_path}
                                />
                                <MediaPicker
                                    label="Small icon (for dark pages)"
                                    value={data.dark_mark_path}
                                    onChange={(path) => setData('dark_mark_path', path)}
                                    error={errors.dark_mark_path}
                                />
                                <MediaPicker
                                    label="Favicon"
                                    value={data.favicon_path}
                                    onChange={(path) => setData('favicon_path', path)}
                                    error={errors.favicon_path}
                                />

                                <Field
                                    label="Accent color"
                                    htmlFor="accent_color"
                                    error={errors.accent_color}
                                >
                                    <div className="flex items-center gap-3">
                                        <input
                                            type="color"
                                            value={data.accent_color}
                                            onChange={(e) => setData('accent_color', e.target.value)}
                                            className="h-11 w-14 shrink-0 cursor-pointer rounded-[10px] border border-divider bg-canvas"
                                            aria-label="Accent color"
                                        />
                                        <Input
                                            id="accent_color"
                                            className={inputClasses}
                                            value={data.accent_color}
                                            onChange={(e) => setData('accent_color', e.target.value)}
                                        />
                                    </div>
                                    <p className="mt-1.5 text-xs text-dim">
                                        Stored only. The admin and the website take their colours from the NexxBuild brand (Deep Teal, Signal Lime) and do not read this.
                                    </p>
                                </Field>
                                <Field label="Default theme" htmlFor="default_theme">
                                    <select
                                        id="default_theme"
                                        value={data.default_theme}
                                        onChange={(e) =>
                                            setData('default_theme', e.target.value as 'dark' | 'light')
                                        }
                                        className={inputClasses}
                                    >
                                        <option value="dark">Dark</option>
                                        <option value="light">Light</option>
                                    </select>
                                </Field>

                                <label className="flex items-center gap-2.5 text-sm text-ink">
                                    <input
                                        type="checkbox"
                                        checked={data.allow_theme_toggle}
                                        onChange={(e) => setData('allow_theme_toggle', e.target.checked)}
                                        className="h-4 w-4 rounded border-divider accent-accent"
                                    />
                                    Let visitors switch between light and dark
                                </label>
                            </aside>
                        </div>
                    </TabsContent>

                    <TabsContent value="contact">
                        <div className="neu grid gap-5 rounded-[16px] p-7 sm:grid-cols-2 lg:grid-cols-3">
                            <Field label="Email" htmlFor="contact_email" error={errors.contact_email}>
                                <Input
                                    id="contact_email"
                                    type="email"
                                    className={inputClasses}
                                    value={data.contact_email}
                                    onChange={(e) => setData('contact_email', e.target.value)}
                                />
                            </Field>
                            <Field
                                label="Phone (optional)"
                                htmlFor="contact_phone"
                                error={errors.contact_phone}
                            >
                                <Input
                                    id="contact_phone"
                                    className={inputClasses}
                                    value={data.contact_phone}
                                    onChange={(e) => setData('contact_phone', e.target.value)}
                                />
                            </Field>
                            <Field
                                label="WhatsApp"
                                htmlFor="contact_whatsapp"
                                error={errors.contact_whatsapp}
                            >
                                <Input
                                    id="contact_whatsapp"
                                    className={inputClasses}
                                    value={data.contact_whatsapp}
                                    onChange={(e) => setData('contact_whatsapp', e.target.value)}
                                    placeholder="+233 53 562 5178"
                                />
                            </Field>
                            <Field
                                label="Location"
                                htmlFor="contact_location"
                                error={errors.contact_location}
                            >
                                <Input
                                    id="contact_location"
                                    className={inputClasses}
                                    value={data.contact_location}
                                    onChange={(e) => setData('contact_location', e.target.value)}
                                />
                            </Field>
                            <div className="sm:col-span-2 lg:col-span-1">
                                <Field
                                    label="Availability text (optional)"
                                    htmlFor="contact_availability_text"
                                    error={errors.contact_availability_text}
                                >
                                    <Input
                                        id="contact_availability_text"
                                        className={inputClasses}
                                        value={data.contact_availability_text}
                                        onChange={(e) => setData('contact_availability_text', e.target.value)}
                                        placeholder="Open for projects"
                                    />
                                    <p className="mt-1.5 text-xs text-dim">
                                        Never a promised response time — just a status line, if you want one.
                                    </p>
                                </Field>
                            </div>
                        </div>
                    </TabsContent>

                    <TabsContent value="seo">
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_380px] lg:items-start">
                            <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                                <Field
                                    label="Default title suffix"
                                    htmlFor="seo_default_title"
                                    error={errors.seo_default_title}
                                >
                                    <Input
                                        id="seo_default_title"
                                        className={inputClasses}
                                        value={data.seo_default_title}
                                        onChange={(e) => setData('seo_default_title', e.target.value)}
                                        placeholder={data.brand_name}
                                    />
                                </Field>
                                <Field
                                    label="Default meta description"
                                    htmlFor="seo_default_description"
                                    error={errors.seo_default_description}
                                >
                                    <textarea
                                        id="seo_default_description"
                                        rows={3}
                                        value={data.seo_default_description}
                                        onChange={(e) => setData('seo_default_description', e.target.value)}
                                        className={`${inputClasses} resize-none`}
                                    />
                                </Field>
                            </div>

                            <aside className="neu flex flex-col gap-5 rounded-[16px] p-7 lg:sticky lg:top-6">
                                <MediaPicker
                                    label="Default social share image"
                                    value={data.seo_default_og_image}
                                    onChange={(path) => setData('seo_default_og_image', path)}
                                    error={errors.seo_default_og_image}
                                />
                                <Field
                                    label="Default robots directive"
                                    htmlFor="seo_robots_default"
                                    error={errors.seo_robots_default}
                                >
                                    <Input
                                        id="seo_robots_default"
                                        className={inputClasses}
                                        value={data.seo_robots_default}
                                        onChange={(e) => setData('seo_robots_default', e.target.value)}
                                    />
                                </Field>
                            </aside>
                        </div>
                    </TabsContent>

                    <TabsContent value="coming-soon">
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_380px] lg:items-start">
                            <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                                <Field
                                    label="Headline"
                                    htmlFor="coming_soon_headline"
                                    error={errors.coming_soon_headline}
                                >
                                    <Input
                                        id="coming_soon_headline"
                                        className={inputClasses}
                                        value={data.coming_soon_headline}
                                        onChange={(e) => setData('coming_soon_headline', e.target.value)}
                                        placeholder={`${data.brand_name} is launching soon`}
                                    />
                                </Field>
                                <Field
                                    label="Message"
                                    htmlFor="coming_soon_message"
                                    error={errors.coming_soon_message}
                                >
                                    <textarea
                                        id="coming_soon_message"
                                        rows={3}
                                        value={data.coming_soon_message}
                                        onChange={(e) => setData('coming_soon_message', e.target.value)}
                                        className={`${inputClasses} resize-none`}
                                    />
                                </Field>
                            </div>

                            <aside className="neu flex flex-col gap-5 rounded-[16px] p-7 lg:sticky lg:top-6">
                                <label className="flex items-center gap-2.5 text-sm text-ink">
                                    <input
                                        type="checkbox"
                                        checked={data.coming_soon_enabled}
                                        onChange={(e) => setData('coming_soon_enabled', e.target.checked)}
                                        className="h-4 w-4 rounded border-divider accent-accent"
                                    />
                                    Show a Coming Soon page to public visitors
                                </label>
                                <p className="-mt-3 text-xs text-dim">
                                    The portal, /status, and your own Super Admin browsing session are never
                                    affected — this only replaces what signed-out visitors see on the public
                                    site.
                                </p>

                                <Field
                                    label="Expected launch date (optional)"
                                    htmlFor="coming_soon_launch_at"
                                    error={errors.coming_soon_launch_at}
                                >
                                    <Input
                                        id="coming_soon_launch_at"
                                        type="date"
                                        className={inputClasses}
                                        value={data.coming_soon_launch_at}
                                        onChange={(e) => setData('coming_soon_launch_at', e.target.value)}
                                    />
                                </Field>
                                <Field
                                    label="Button label (optional)"
                                    htmlFor="coming_soon_cta_label"
                                    error={errors.coming_soon_cta_label}
                                >
                                    <Input
                                        id="coming_soon_cta_label"
                                        className={inputClasses}
                                        value={data.coming_soon_cta_label}
                                        onChange={(e) => setData('coming_soon_cta_label', e.target.value)}
                                        placeholder="Get in touch"
                                    />
                                </Field>
                                <Field
                                    label="Button URL (optional)"
                                    htmlFor="coming_soon_cta_url"
                                    error={errors.coming_soon_cta_url}
                                >
                                    <Input
                                        id="coming_soon_cta_url"
                                        className={inputClasses}
                                        value={data.coming_soon_cta_url}
                                        onChange={(e) => setData('coming_soon_cta_url', e.target.value)}
                                        placeholder="mailto:hello@example.com"
                                    />
                                </Field>
                            </aside>
                        </div>
                    </TabsContent>

                    <TabsContent value="analytics">
                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-[1fr_380px] lg:items-start">
                            <div className="neu flex flex-col gap-5 rounded-[16px] p-7">
                                <Field
                                    label="GA4 measurement ID"
                                    htmlFor="ga4_measurement_id"
                                    error={errors.ga4_measurement_id}
                                >
                                    <Input
                                        id="ga4_measurement_id"
                                        className={inputClasses}
                                        value={data.ga4_measurement_id}
                                        onChange={(e) => setData('ga4_measurement_id', e.target.value)}
                                        placeholder="G-XXXXXXXXXX"
                                    />
                                    <p className="mt-1.5 text-xs text-dim">
                                        Found in Google Analytics under Admin → Data Streams → your web
                                        stream. Not a secret — it's visible in every pageview request once
                                        enabled.
                                    </p>
                                </Field>
                            </div>

                            <aside className="neu flex flex-col gap-5 rounded-[16px] p-7 lg:sticky lg:top-6">
                                <label className="flex items-center gap-2.5 text-sm text-ink">
                                    <input
                                        type="checkbox"
                                        checked={data.ga4_enabled}
                                        onChange={(e) => setData('ga4_enabled', e.target.checked)}
                                        className="h-4 w-4 rounded border-divider accent-accent"
                                    />
                                    Track public site visits with Google Analytics
                                </label>
                                <p className="-mt-3 text-xs text-dim">
                                    Only loads on public pages — never in the portal, client area, installer,
                                    or status page. No script loads at all unless this is enabled and a
                                    measurement ID is set.
                                </p>
                            </aside>
                        </div>
                    </TabsContent>
                </Tabs>
            </form>
        </PortalLayout>
    );
}
