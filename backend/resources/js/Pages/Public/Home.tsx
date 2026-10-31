import PublicLayout from '@/Layouts/PublicLayout';
import { Seo } from '@/components/marketing/Seo';
import { Hero } from '@/components/marketing/Hero';
import { Marquee } from '@/components/marketing/Marquee';
import { Capabilities } from '@/components/marketing/Capabilities';
import { WorkShowcase } from '@/components/marketing/WorkShowcase';
import { ProductsShowcase } from '@/components/marketing/ProductsShowcase';
import { WhyKmd } from '@/components/marketing/WhyKmd';
import { TrustSystem } from '@/components/marketing/TrustSystem';
import { TechWall } from '@/components/marketing/TechWall';
import { Process } from '@/components/marketing/Process';
import { Testimonials } from '@/components/marketing/Testimonials';
import { Faq } from '@/components/marketing/Faq';
import { CtaBand } from '@/components/marketing/CtaBand';
import { JournalShowcase } from '@/components/marketing/JournalShowcase';
import { Reveal } from '@/components/marketing/Reveal';
import {
    type Faq as FaqItem,
    type HomepageSetting,
    type MarqueeImage,
    type Post,
    type Project,
    type Service,
    type Technology,
    type Testimonial,
    type TrustItem,
} from '@/types/models';

export default function Home({
    homepageSettings: settings,
    trustItems,
    services,
    technologies,
    faqs,
    testimonials,
    projects,
    marqueeImages,
    recentPosts,
}: {
    homepageSettings: HomepageSetting;
    trustItems: TrustItem[];
    services: Service[];
    technologies: Technology[];
    faqs: FaqItem[];
    testimonials: Testimonial[];
    projects: Project[];
    marqueeImages: MarqueeImage[];
    recentPosts: Post[];
}) {
    return (
        <PublicLayout>
            <Seo title="Kwesi Moore Digital — WordPress, Ecommerce & Software Studio" path="/" />

            {settings.hero_visible && <Hero settings={settings} />}
            <Marquee images={marqueeImages} />
            {settings.work_visible && (
                <WorkShowcase
                    projects={projects}
                    heading={settings.work_heading}
                    description={settings.work_description}
                />
            )}
            {settings.trust_visible && (
                <TrustSystem
                    items={trustItems}
                    heading={settings.trust_heading}
                    description={settings.trust_description}
                />
            )}
            {settings.capabilities_visible && <Capabilities services={services} />}
            {settings.process_visible && <Process />}
            {settings.whykmd_visible && <WhyKmd />}
            {settings.techwall_visible && <TechWall technologies={technologies} />}
            {settings.products_visible && <ProductsShowcase />}
            {settings.testimonials_visible && (
                <Testimonials testimonials={testimonials} heading={settings.testimonials_heading} />
            )}

            <JournalShowcase posts={recentPosts} />

            {settings.faq_visible && faqs.length > 0 && (
                <section className="border-t border-divider">
                    <div className="mx-auto lg:max-w-[85vw] px-5 py-20 lg:px-8 lg:py-28">
                        <Reveal>
                            <h2 className="font-display text-3xl font-semibold tracking-tight sm:text-4xl">
                                {settings.faq_heading || 'Questions people usually ask'}
                            </h2>
                        </Reveal>
                        <Faq items={faqs} className="mt-8" />
                    </div>
                </section>
            )}

            {settings.cta_visible && (
                <CtaBand
                    heading={settings.cta_heading}
                    copy={settings.cta_copy}
                    buttonLabel={settings.cta_button_label}
                    buttonHref={settings.cta_button_href}
                />
            )}
        </PublicLayout>
    );
}
