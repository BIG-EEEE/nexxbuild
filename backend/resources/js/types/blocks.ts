/**
 * Mirrors App\Support\Blog\BlockTypes / BlockSanitizer's output shape
 * (M13.1) — the closed block vocabulary the editor and the public
 * renderer both consume. Extending this list means updating the PHP
 * sanitizer's matching case too; neither side works alone.
 */

export type BlockType =
    | 'paragraph'
    | 'heading'
    | 'image'
    | 'gallery'
    | 'video'
    | 'quote'
    | 'callout'
    | 'divider'
    | 'list'
    | 'table'
    | 'button'
    | 'embed'
    | 'image_text'
    | 'columns'
    | 'faq'
    | 'related_services'
    | 'related_projects'
    | 'related_products'
    | 'hero'
    | 'cta'
    | 'stats'
    | 'logo_cloud'
    | 'card_grid'
    | 'carousel'
    | 'tabs'
    | 'timeline'
    | 'testimonials'
    | 'form';

export interface ParagraphData {
    html: string;
}

export interface HeadingData {
    level: 2 | 3 | 4;
    text: string;
}

export interface ImageData {
    src: string;
    alt: string;
    caption: string | null;
    credit: string | null;
}

export interface GalleryData {
    images: { src: string; alt: string; caption: string | null }[];
}

export interface VideoData {
    provider: 'youtube' | 'vimeo';
    url: string;
    caption: string | null;
}

export interface QuoteData {
    text: string;
    attribution: string | null;
    source: string | null;
}

export interface CalloutData {
    variant: 'info' | 'tip' | 'warning' | 'success' | 'important';
    html: string;
}

export interface ListData {
    style: 'bullet' | 'numbered' | 'checklist';
    items: string[];
}

export interface TableData {
    headers: string[];
    rows: string[][];
}

export interface ButtonData {
    label: string;
    url: string;
    newTab: boolean;
    variant: 'primary' | 'secondary';
}

export interface EmbedData {
    provider: string;
    url: string;
}

export interface ImageTextData {
    image: string | null;
    imageAlt: string;
    heading: string;
    html: string;
    ctaLabel: string | null;
    ctaUrl: string | null;
    imagePosition: 'left' | 'right';
}

export interface ColumnData {
    heading: string;
    html: string;
}

export interface ColumnsData {
    left: ColumnData;
    right: ColumnData;
}

export interface FaqData {
    items: { question: string; answer: string }[];
}

/** Admin editor form only holds IDs — the public/preview page instead
 *  receives real hydrated records from BlockHydrator (never client-
 *  resolved), so these two shapes are deliberately different. */
export interface RelatedServicesData {
    service_ids: number[];
    services?: { slug: string; name: string; tagline: string }[];
}

export interface RelatedProjectsData {
    project_ids: number[];
    projects?: { slug: string; name: string; summary: string | null; featured_image: string | null }[];
}

export interface RelatedProductsData {
    product_ids: number[];
    products?: {
        slug: string;
        name: string;
        short_description: string | null;
        featured_image: string | null;
    }[];
}

export interface HeroData {
    eyebrow: string;
    headline: string;
    subheading: string;
    image: string | null;
    imageAlt: string;
    primaryLabel: string | null;
    primaryUrl: string | null;
    secondaryLabel: string | null;
    secondaryUrl: string | null;
}

export interface CtaData {
    heading: string;
    html: string;
    buttonLabel: string | null;
    buttonUrl: string | null;
}

export interface StatsData {
    items: { value: string; label: string }[];
}

export interface LogoCloudData {
    items: { image: string; alt: string; url: string | null }[];
}

export interface CardGridData {
    columns: 2 | 3 | 4;
    items: { icon: string | null; heading: string; text: string; url: string | null; label: string | null }[];
}

export interface CarouselData {
    items: { image: string; alt: string; heading: string | null; text: string | null }[];
}

export interface TabsData {
    items: { label: string; heading: string; html: string }[];
}

export interface TimelineData {
    items: { title: string; date: string | null; text: string }[];
}

/** Admin editor form only holds IDs — the public/preview page instead
 *  receives real hydrated records from BlockHydrator, same posture as
 *  RelatedServicesData/RelatedProjectsData/RelatedProductsData above. */
export interface TestimonialsData {
    testimonial_ids: number[];
    testimonials?: {
        author: string;
        role: string | null;
        company: string | null;
        avatar: string | null;
        quote: string;
    }[];
}

/** Admin editor form only holds `form_id` — the public/preview page
 *  instead receives a real hydrated form definition from BlockHydrator,
 *  same posture as TestimonialsData/RelatedServicesData above. */
export interface FormBlockData {
    form_id: number;
    form?: import('@/types/forms').HydratedForm | null;
}

export type BlockData =
    | ParagraphData
    | HeadingData
    | ImageData
    | GalleryData
    | VideoData
    | QuoteData
    | CalloutData
    | Record<string, never>
    | ListData
    | TableData
    | ButtonData
    | EmbedData
    | ImageTextData
    | ColumnsData
    | FaqData
    | RelatedServicesData
    | RelatedProjectsData
    | RelatedProductsData
    | HeroData
    | CtaData
    | StatsData
    | LogoCloudData
    | CardGridData
    | CarouselData
    | TabsData
    | TimelineData
    | TestimonialsData
    | FormBlockData;

export interface Block {
    id: string;
    type: BlockType;
    data: BlockData;
}
