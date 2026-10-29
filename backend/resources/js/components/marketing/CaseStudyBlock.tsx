import { CtaBlock } from '@/components/marketing/case-study-blocks/CtaBlock';
import { CustomBlock } from '@/components/marketing/case-study-blocks/CustomBlock';
import { FullBleedImageBlock } from '@/components/marketing/case-study-blocks/FullBleedImageBlock';
import { GalleryBlock } from '@/components/marketing/case-study-blocks/GalleryBlock';
import { ImageTextBlock } from '@/components/marketing/case-study-blocks/ImageTextBlock';
import { MetricsBlock } from '@/components/marketing/case-study-blocks/MetricsBlock';
import { TestimonialBlock } from '@/components/marketing/case-study-blocks/TestimonialBlock';
import { TimelineBlock } from '@/components/marketing/case-study-blocks/TimelineBlock';
import { type ProjectSection, type Testimonial } from '@/types/models';

/**
 * The lookup architecture M0/M4 call for: `project_sections.type` maps to
 * exactly one renderer. Adding a new block type is one entry here plus one
 * component file — never a growing if/else chain in a single component.
 */
export function CaseStudyBlock({
    section,
    index,
    testimonials,
}: {
    section: ProjectSection;
    index: number;
    testimonials: Testimonial[];
}) {
    switch (section.type) {
        case 'gallery':
            return <GalleryBlock content={section.content} />;
        case 'image_text':
            return <ImageTextBlock content={section.content} index={index} />;
        case 'full_bleed_image':
            return <FullBleedImageBlock content={section.content} />;
        case 'metrics':
            return <MetricsBlock content={section.content} />;
        case 'testimonial':
            return <TestimonialBlock testimonials={testimonials} />;
        case 'timeline':
            return <TimelineBlock content={section.content} />;
        case 'cta':
            return <CtaBlock content={section.content} />;
        case 'custom':
            return <CustomBlock content={section.content} />;
        default:
            return null;
    }
}
