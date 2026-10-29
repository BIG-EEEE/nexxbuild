import {
    BarChart3,
    Briefcase,
    Building2,
    ClipboardList,
    Columns2,
    Grid3x3,
    Heading2,
    HelpCircle,
    History,
    Image as ImageIcon,
    Images,
    Images as CarouselIcon,
    LayoutPanelLeft,
    List,
    Megaphone,
    Minus,
    MousePointerClick,
    Pilcrow,
    Quote as QuoteIcon,
    Quote as TestimonialIcon,
    Rows3,
    ShoppingBag,
    Sparkles,
    Table2,
    Video as VideoIcon,
    Wrench,
    Zap,
    type LucideIcon,
} from 'lucide-react';
import { type Block, type BlockData, type BlockType } from '@/types/blocks';

/**
 * The closed block vocabulary's client-side counterpart to
 * App\Support\Blog\BlockTypes — a registry, not an if/else chain, so
 * adding a block type means adding one entry here (plus its editor and
 * renderer), not touching every place a switch statement lived.
 */

export type BlockGroup = 'CONTENT' | 'MEDIA' | 'LAYOUT' | 'MARKETING' | 'CONVERSION' | 'CONTENT DISCOVERY';

export interface BlockCatalogEntry {
    type: BlockType;
    label: string;
    description: string;
    icon: LucideIcon;
    group: BlockGroup;
    defaultData: () => BlockData;
}

export const BLOCK_CATALOG: BlockCatalogEntry[] = [
    {
        type: 'paragraph',
        label: 'Paragraph',
        description: 'A block of body text.',
        icon: Pilcrow,
        group: 'CONTENT',
        defaultData: () => ({ html: '' }),
    },
    {
        type: 'heading',
        label: 'Heading',
        description: 'Section heading (H2–H4).',
        icon: Heading2,
        group: 'CONTENT',
        defaultData: () => ({ level: 2, text: '' }),
    },
    {
        type: 'list',
        label: 'List',
        description: 'Bullet, numbered, or checklist.',
        icon: List,
        group: 'CONTENT',
        defaultData: () => ({ style: 'bullet', items: [''] }),
    },
    {
        type: 'quote',
        label: 'Quote',
        description: 'A pull quote with attribution.',
        icon: QuoteIcon,
        group: 'CONTENT',
        defaultData: () => ({ text: '', attribution: null, source: null }),
    },
    {
        type: 'callout',
        label: 'Callout',
        description: 'Info, tip, warning, success, or important note.',
        icon: Megaphone,
        group: 'CONTENT',
        defaultData: () => ({ variant: 'info', html: '' }),
    },
    {
        type: 'faq',
        label: 'FAQ',
        description: 'Question and answer pairs.',
        icon: HelpCircle,
        group: 'CONTENT',
        defaultData: () => ({ items: [{ question: '', answer: '' }] }),
    },
    {
        type: 'image',
        label: 'Image',
        description: 'A single image with alt text and caption.',
        icon: ImageIcon,
        group: 'MEDIA',
        defaultData: () => ({ src: '', alt: '', caption: null, credit: null }),
    },
    {
        type: 'gallery',
        label: 'Gallery',
        description: 'A grid of multiple images.',
        icon: Images,
        group: 'MEDIA',
        defaultData: () => ({ images: [] }),
    },
    {
        type: 'video',
        label: 'Video',
        description: 'A YouTube or Vimeo embed.',
        icon: VideoIcon,
        group: 'MEDIA',
        defaultData: () => ({ provider: 'youtube', url: '', caption: null }),
    },
    {
        type: 'embed',
        label: 'Embed',
        description: 'Embedded content from a supported provider.',
        icon: VideoIcon,
        group: 'MEDIA',
        defaultData: () => ({ provider: 'youtube', url: '' }),
    },
    {
        type: 'divider',
        label: 'Divider',
        description: 'A horizontal rule.',
        icon: Minus,
        group: 'LAYOUT',
        defaultData: () => ({}),
    },
    {
        type: 'table',
        label: 'Table',
        description: 'A simple data table.',
        icon: Table2,
        group: 'LAYOUT',
        defaultData: () => ({ headers: ['', ''], rows: [['', '']] }),
    },
    {
        type: 'columns',
        label: 'Columns',
        description: 'Two columns side by side.',
        icon: Columns2,
        group: 'LAYOUT',
        defaultData: () => ({
            left: { heading: '', html: '' },
            right: { heading: '', html: '' },
        }),
    },
    {
        type: 'image_text',
        label: 'Image + text',
        description: 'An image paired with a heading and text.',
        icon: LayoutPanelLeft,
        group: 'LAYOUT',
        defaultData: () => ({
            image: null,
            imageAlt: '',
            heading: '',
            html: '',
            ctaLabel: null,
            ctaUrl: null,
            imagePosition: 'left',
        }),
    },
    {
        type: 'button',
        label: 'Button / CTA',
        description: 'A call-to-action button.',
        icon: MousePointerClick,
        group: 'CONVERSION',
        defaultData: () => ({ label: '', url: '', newTab: false, variant: 'primary' }),
    },
    {
        type: 'hero',
        label: 'Hero',
        description: 'A big intro moment — headline, copy, image, CTAs.',
        icon: Sparkles,
        group: 'MARKETING',
        defaultData: () => ({
            eyebrow: '',
            headline: '',
            subheading: '',
            image: null,
            imageAlt: '',
            primaryLabel: null,
            primaryUrl: null,
            secondaryLabel: null,
            secondaryUrl: null,
        }),
    },
    {
        type: 'cta',
        label: 'CTA band',
        description: 'A full-width call-to-action banner.',
        icon: Zap,
        group: 'MARKETING',
        defaultData: () => ({ heading: '', html: '', buttonLabel: null, buttonUrl: null }),
    },
    {
        type: 'stats',
        label: 'Stats',
        description: 'A row of key numbers.',
        icon: BarChart3,
        group: 'MARKETING',
        defaultData: () => ({ items: [{ value: '', label: '' }] }),
    },
    {
        type: 'logo_cloud',
        label: 'Logo cloud',
        description: 'A row of client or partner logos.',
        icon: Building2,
        group: 'MARKETING',
        defaultData: () => ({ items: [] }),
    },
    {
        type: 'card_grid',
        label: 'Card grid',
        description: 'A grid of icon cards — features, services, benefits.',
        icon: Grid3x3,
        group: 'LAYOUT',
        defaultData: () => ({
            columns: 3,
            items: [{ icon: null, heading: '', text: '', url: null, label: null }],
        }),
    },
    {
        type: 'carousel',
        label: 'Carousel',
        description: 'A swipeable image slider.',
        icon: CarouselIcon,
        group: 'MEDIA',
        defaultData: () => ({ items: [] }),
    },
    {
        type: 'tabs',
        label: 'Tabs',
        description: 'Tabbed content panels.',
        icon: Rows3,
        group: 'LAYOUT',
        defaultData: () => ({ items: [{ label: '', heading: '', html: '' }] }),
    },
    {
        type: 'timeline',
        label: 'Timeline',
        description: 'A vertical sequence of steps or milestones.',
        icon: History,
        group: 'LAYOUT',
        defaultData: () => ({ items: [{ title: '', date: null, text: '' }] }),
    },
    {
        type: 'testimonials',
        label: 'Testimonials',
        description: 'A grid of client quotes.',
        icon: TestimonialIcon,
        group: 'MARKETING',
        defaultData: () => ({ testimonial_ids: [] }),
    },
    {
        type: 'form',
        label: 'Form',
        description: 'Embed a form built in the Form Builder.',
        icon: ClipboardList,
        group: 'CONVERSION',
        defaultData: () => ({ form_id: 0 }),
    },
    {
        type: 'related_services',
        label: 'Related services',
        description: 'Link to relevant services.',
        icon: Wrench,
        group: 'CONTENT DISCOVERY',
        defaultData: () => ({ service_ids: [] }),
    },
    {
        type: 'related_projects',
        label: 'Related projects',
        description: 'Link to relevant work.',
        icon: Briefcase,
        group: 'CONTENT DISCOVERY',
        defaultData: () => ({ project_ids: [] }),
    },
    {
        type: 'related_products',
        label: 'Related products',
        description: 'Link to relevant products.',
        icon: ShoppingBag,
        group: 'CONTENT DISCOVERY',
        defaultData: () => ({ product_ids: [] }),
    },
];

export const BLOCK_CATALOG_BY_TYPE: Record<BlockType, BlockCatalogEntry> = Object.fromEntries(
    BLOCK_CATALOG.map((entry) => [entry.type, entry]),
) as Record<BlockType, BlockCatalogEntry>;

export const BLOCK_GROUPS: BlockGroup[] = [
    'CONTENT',
    'MEDIA',
    'LAYOUT',
    'MARKETING',
    'CONVERSION',
    'CONTENT DISCOVERY',
];

export function newBlock(type: BlockType): Block {
    return {
        id: crypto.randomUUID(),
        type,
        data: BLOCK_CATALOG_BY_TYPE[type].defaultData(),
    };
}
