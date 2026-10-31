/**
 * Shapes mirroring the Eloquent models' JSON serialization (M3). Kept in
 * sync by hand — there's no shared schema codegen in this project yet.
 */

import { type Block } from '@/types/blocks';

export interface Technology {
    id: number;
    slug: string;
    name: string;
    icon: string | null;
    category: 'Build' | 'Design' | 'Commerce' | 'Growth' | null;
}

export interface Faq {
    id: number;
    question: string;
    answer: string;
    status: 'draft' | 'published';
    order: number;
}

export interface Service {
    id: number;
    slug: string;
    name: string;
    tagline: string;
    short_description: string;
    description: string;
    problem: string | null;
    outcomes: string[] | null;
    icon: string | null;
    featured_image: string | null;
    status: 'draft' | 'published' | 'archived';
    is_featured: boolean;
    order: number;
    technologies?: Technology[];
    faqs?: Faq[];
}

export interface Testimonial {
    id: number;
    author: string;
    role: string | null;
    company: string | null;
    avatar: string | null;
    quote: string;
    rating: number | null;
    is_featured: boolean;
}

export interface Client {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
    notes: string | null;
    projects_count?: number;
    users_count?: number;
}

export type InquiryStatus = 'new' | 'reviewing' | 'contacted' | 'proposal' | 'won' | 'lost';

export interface ContactSubmission {
    id: number;
    name: string;
    email: string;
    company: string | null;
    service: string | null;
    message: string;
    created_at: string;
    handled_at: string | null;
    status: InquiryStatus;
    pricing_plan: { id: number; name: string } | null;
    converted_client: { id: number; name: string } | null;
}

export type ProjectStatus =
    | 'inquiry'
    | 'planning'
    | 'active'
    | 'review'
    | 'client_approval'
    | 'on_hold'
    | 'completed'
    | 'archived'
    | 'cancelled';

export type MilestoneStatus = 'upcoming' | 'in_progress' | 'review' | 'approved' | 'complete' | 'blocked';

export type RequestStatus = 'open' | 'in_progress' | 'awaiting_client' | 'resolved' | 'closed';
export type RequestPriority = 'low' | 'normal' | 'high' | 'urgent';
export type RequestCategory = 'content' | 'feedback' | 'correction' | 'information' | 'approval' | 'general';

export type FileCategory = 'brand_assets' | 'content' | 'design' | 'documents' | 'deliverables' | 'other';

export interface MilestoneApproval {
    id: number;
    action: 'approved' | 'changes_requested';
    comment: string | null;
    created_at: string;
    user?: { id: number; name: string } | null;
}

export interface ProjectMilestone {
    id: number;
    project_id: number;
    title: string;
    description: string | null;
    status: MilestoneStatus;
    order: number;
    due_date: string | null;
    completed_date: string | null;
    client_visible: boolean;
    requires_client_approval: boolean;
    approvals?: MilestoneApproval[];
    project?: { id: number; name: string; slug: string } | null;
}

export interface ProjectMessage {
    id: number;
    project_id: number;
    project_request_id: number | null;
    body: string;
    created_at: string;
    author: { id: number; name: string } | null;
}

export interface ProjectRequestItem {
    id: number;
    project_id: number;
    title: string;
    description: string;
    category: RequestCategory;
    status: RequestStatus;
    priority: RequestPriority;
    created_at: string;
    updated_at: string;
    requester?: { id: number; name: string } | null;
    assignee?: { id: number; name: string } | null;
    project?: {
        id: number;
        name: string;
        slug: string;
        client_id: number | null;
        client?: { id: number; name: string } | null;
    } | null;
    messages?: ProjectMessage[];
}

export interface ProjectActivityItem {
    id: number;
    type: string;
    description: string;
    created_at: string;
    causer: { id: number; name: string } | null;
    project?: { id: number; name: string; slug: string } | null;
}

export interface ProjectFileItem {
    id: number;
    project_id: number;
    original_filename: string;
    mime_type: string;
    size: number;
    category: FileCategory;
    client_visible: boolean;
    created_at: string;
    uploader: { id: number; name: string } | null;
}

export type ProjectAssignmentRole = 'manager' | 'developer';

export interface ProjectAssignment {
    id: number;
    project_id: number;
    user_id: number;
    role: ProjectAssignmentRole;
    created_at: string;
    user: { id: number; name: string; email?: string } | null;
    assigned_by?: { id: number; name: string } | null;
}

export type PricingCurrency = 'GHS' | 'USD' | 'EUR' | 'GBP';
export type PriceDisplayMode = 'fixed' | 'starting_from' | 'custom_quote';

export interface PricingCategory {
    id: number;
    slug: string;
    name: string;
    description: string | null;
    is_active: boolean;
    order: number;
}

export interface PricingPlanPrice {
    id: number;
    pricing_plan_id: number;
    currency: PricingCurrency;
    amount: string;
}

export interface PricingFeature {
    id: number;
    name: string;
    description: string | null;
    icon: string | null;
    group: string | null;
    order: number;
    pivot?: {
        is_included: boolean;
        value_override: string | null;
        order: number;
    };
}

export interface PricingPlan {
    id: number;
    pricing_category_id: number | null;
    project_id: number | null;
    slug: string;
    name: string;
    eyebrow: string | null;
    short_description: string | null;
    long_description: string | null;
    price_display_mode: PriceDisplayMode;
    billing_label: string | null;
    cta_label: string | null;
    cta_url: string | null;
    is_featured: boolean;
    is_active: boolean;
    order: number;
    note: string | null;
    delivery_timeframe: string | null;
    revisions_info: string | null;
    suitability_text: string | null;
    image_path: string | null;
    category?: PricingCategory | null;
    project?: {
        id: number;
        name: string;
        slug: string;
        role: string | null;
        external_url: string | null;
    } | null;
    prices?: PricingPlanPrice[];
    services?: { id: number; name: string }[];
    features?: PricingFeature[];
}

export interface PricingSetting {
    id: number;
    hero_eyebrow: string | null;
    hero_heading: string | null;
    hero_subtext: string | null;
    decision_heading: string | null;
    decision_copy: string | null;
    custom_heading: string | null;
    custom_copy: string | null;
    custom_cta_label: string | null;
    custom_cta_href: string | null;
    faq_ids: number[] | null;
    default_currency: PricingCurrency;
    enabled_currencies: PricingCurrency[];
    seo?: {
        title: string | null;
        description: string | null;
        canonical_url: string | null;
        og_image: string | null;
        robots: string | null;
    } | null;
}

export interface TrustItem {
    id: number;
    icon: string | null;
    name: string;
    description: string;
    is_active: boolean;
    order: number;
}

export interface HomepageSetting {
    id: number;
    hero_visible: boolean;
    hero_eyebrow: string | null;
    hero_headline_line_1: string | null;
    hero_headline_line_2: string | null;
    hero_supporting_copy: string | null;
    hero_image_path: string | null;
    hero_image_alt: string | null;
    hero_primary_cta_label: string | null;
    hero_primary_cta_href: string | null;
    hero_secondary_cta_label: string | null;
    hero_secondary_cta_href: string | null;
    hero_recent_work_note: string | null;
    work_visible: boolean;
    work_heading: string | null;
    work_description: string | null;
    work_count: number;
    work_project_ids: number[] | null;
    trust_visible: boolean;
    trust_heading: string | null;
    trust_description: string | null;
    capabilities_visible: boolean;
    process_visible: boolean;
    whykmd_visible: boolean;
    techwall_visible: boolean;
    products_visible: boolean;
    testimonials_visible: boolean;
    testimonials_heading: string | null;
    testimonial_ids: number[] | null;
    faq_visible: boolean;
    faq_heading: string | null;
    faq_ids: number[] | null;
    cta_visible: boolean;
    cta_heading: string | null;
    cta_copy: string | null;
    cta_button_label: string | null;
    cta_button_href: string | null;
}

export interface SiteSetting {
    id: number;
    brand_name: string;
    short_name: string;
    logo_path: string | null;
    dark_logo_path: string | null;
    mark_path: string | null;
    dark_mark_path: string | null;
    favicon_path: string | null;
    accent_color: string;
    default_theme: 'dark' | 'light';
    allow_theme_toggle: boolean;
    footer_text: string | null;
    footer_copyright: string | null;
    contact_email: string | null;
    contact_phone: string | null;
    contact_whatsapp: string | null;
    contact_location: string | null;
    contact_availability_text: string | null;
    seo_default_title: string | null;
    seo_default_description: string | null;
    seo_default_og_image: string | null;
    seo_robots_default: string;
    status_page_enabled: boolean;
    docs_url: string | null;
    status_support_title: string | null;
    status_support_description: string | null;
    status_support_link: string | null;
    coming_soon_enabled: boolean;
    coming_soon_headline: string | null;
    coming_soon_message: string | null;
    coming_soon_launch_at: string | null;
    coming_soon_cta_label: string | null;
    coming_soon_cta_url: string | null;
    ga4_enabled: boolean;
    ga4_measurement_id: string | null;
}

export interface SocialLink {
    id: number;
    label: string;
    url: string;
    icon: string | null;
    is_active: boolean;
    order: number;
}

export interface NavigationItem {
    id: number;
    label: string;
    href: string;
    group: 'primary' | 'footer';
    is_active: boolean;
    is_external: boolean;
    open_in_new_tab: boolean;
    order: number;
}

export interface MarqueeImage {
    id: number;
    path: string;
    alt_text: string | null;
}

export interface MediaVariantEntry {
    webp: string;
    avif?: string;
    fallback?: string;
    width: number;
    height: number;
}

export interface MediaItem {
    id: number;
    path: string;
    thumbnail_path: string | null;
    filename: string;
    original_filename: string;
    mime_type: string;
    size: number;
    width: number | null;
    height: number | null;
    alt_text: string | null;
    title: string | null;
    caption: string | null;
    description: string | null;
    created_at: string;
    in_use?: boolean;
    optimized_size: number | null;
    variants: Record<string, MediaVariantEntry> | null;
    processing_status: 'PENDING' | 'PROCESSING' | 'COMPLETED' | 'FAILED' | 'SKIPPED';
    processing_error: string | null;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

export interface ProjectCategory {
    id: number;
    slug: string;
    name: string;
    order: number;
}

export interface ProjectMedia {
    id: number;
    path: string;
    type: 'screenshot' | 'logo' | 'video';
    alt_text: string | null;
    caption: string | null;
    order: number;
}

export type ProjectSectionType =
    'gallery' | 'image_text' | 'full_bleed_image' | 'metrics' | 'testimonial' | 'timeline' | 'cta' | 'custom';

export interface ProjectSection {
    id: number;
    type: ProjectSectionType;
    content: Record<string, unknown>;
    order: number;
}

/** Shape of `ProjectSection.content` when `type === 'metrics'`. */
export interface ProjectMetric {
    metric: string;
    label: string;
    context?: string;
    source?: string;
}

/** Shape of `ProjectSection.content` when `type === 'timeline'`. */
export interface ProjectTimelineEntry {
    title: string;
    description?: string;
    date?: string;
    status?: string;
}

export interface Project {
    id: number;
    slug: string;
    name: string;
    client_id: number | null;
    status: ProjectStatus;
    start_date: string | null;
    end_date: string | null;
    budget: number | null;
    internal_notes: string | null;
    updated_at?: string;
    open_requests_count?: number;
    milestones_count?: number;
    requests_count?: number;

    is_public: boolean;
    summary: string | null;
    overview: string | null;
    challenge: string | null;
    strategy: string | null;
    results: string | null;
    featured_image: string | null;
    external_url: string | null;
    role: string | null;
    is_featured: boolean;
    has_film?: boolean;
    published_at: string | null;
    order: number;

    client?: Client | null;
    categories?: ProjectCategory[];
    technologies?: Technology[];
    services?: Service[];
    media?: ProjectMedia[];
    sections?: ProjectSection[];
    testimonials?: Testimonial[];
    milestones?: ProjectMilestone[];
    requests?: ProjectRequestItem[];
    messages?: ProjectMessage[];
    activities?: ProjectActivityItem[];
    files?: ProjectFileItem[];
    assignments?: ProjectAssignment[];
}

// ── M11 Commerce ────────────────────────────────────────────────────

export type ProductType = 'digital' | 'service' | 'package';
export type OrderStatus = 'pending' | 'processing' | 'completed' | 'cancelled' | 'refunded';
export type PaymentStatus = 'pending' | 'paid' | 'failed' | 'refunded';

export interface ProductCategory {
    id: number;
    slug: string;
    name: string;
    description: string | null;
    is_active: boolean;
    order: number;
    products_count?: number;
}

export interface Product {
    id: number;
    slug: string;
    name: string;
    short_description: string | null;
    description: string | null;
    product_category_id: number | null;
    pricing_plan_id: number | null;
    product_type: ProductType;
    featured_image: string | null;
    gallery: string[] | null;
    price: string;
    sale_price: string | null;
    currency: PricingCurrency;
    is_active: boolean;
    is_featured: boolean;
    purchase_enabled: boolean;
    availability_note: string | null;
    order: number;
    category?: ProductCategory | null;
    order_items_count?: number;
    seo?: {
        title: string | null;
        description: string | null;
        canonical_url: string | null;
        og_image: string | null;
        robots: string | null;
    } | null;
}

export interface CartLine {
    product: Product;
    quantity: number;
    subtotal: string;
}

export interface OrderItemRecord {
    id: number;
    order_id: number;
    product_id: number | null;
    product_name: string;
    unit_price: string;
    quantity: number;
    subtotal: string;
    product?: { id: number; name: string; slug: string } | null;
}

export interface PaymentRecord {
    id: number;
    order_id: number;
    provider: string;
    reference: string;
    amount: string;
    currency: string;
    status: PaymentStatus;
    paid_at: string | null;
    created_at: string;
}

export interface OrderRecord {
    id: number;
    order_number: string;
    user_id: number | null;
    client_id: number | null;
    customer_name: string;
    customer_email: string;
    customer_phone: string | null;
    currency: string;
    subtotal: string;
    discount_total: string;
    total: string;
    status: OrderStatus;
    payment_status: PaymentStatus;
    payment_provider: string | null;
    payment_reference: string | null;
    notes: string | null;
    created_at: string;
    updated_at: string;
    items?: OrderItemRecord[];
    payments?: PaymentRecord[];
    user?: { id: number; name: string; email: string } | null;
    client?: { id: number; name: string } | null;
}

// M13 — Blog / content publishing.

export interface PostCategory {
    id: number;
    slug: string;
    name: string;
    description: string | null;
    posts_count?: number;
    seo?: {
        title: string | null;
        description: string | null;
    } | null;
}

export interface PostTag {
    id: number;
    slug: string;
    name: string;
    posts_count?: number;
}

export interface PostAuthor {
    id: number;
    name: string;
    slug: string | null;
    bio: string | null;
}

export interface Post {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    content: Block[];
    post_category_id: number | null;
    author_id: number | null;
    featured_image: string | null;
    featured_image_alt: string | null;
    status: 'draft' | 'published';
    published_at: string | null;
    is_featured: boolean;
    reading_time: number;
    created_at: string;
    updated_at: string;
    category?: { id: number; name: string; slug?: string } | null;
    author?: { id: number; name: string; slug?: string | null; bio?: string | null } | null;
    tags?: PostTag[];
    seo?: {
        title: string | null;
        description: string | null;
        canonical_url: string | null;
        og_image: string | null;
        robots: string | null;
    } | null;
}

export type PageTemplate = 'blank' | 'standard' | 'landing' | 'contact' | 'legal' | 'services' | 'careers';

export interface Page {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    content: Block[];
    template: PageTemplate;
    author_id: number | null;
    featured_image: string | null;
    featured_image_alt: string | null;
    status: 'draft' | 'published';
    published_at: string | null;
    created_at: string;
    updated_at: string;
    author?: { id: number; name: string } | null;
    seo?: {
        title: string | null;
        description: string | null;
        canonical_url: string | null;
        og_image: string | null;
        robots: string | null;
    } | null;
}
