<?php

namespace Database\Seeders;

use App\Models\Form;
use Illuminate\Database\Seeder;

/**
 * Seeds the one "Start a Project" Form through the exact same Eloquent
 * models the admin Form Builder UI writes to — no bespoke schema of its
 * own. Covers the shared Client Info / Project Basics / Branding
 * sections plus four fully-built project types (Business Website,
 * E-commerce, Blog/News, Portfolio); the remaining project types are
 * selectable now (nothing 404s) and fall back to the shared sections —
 * KMD extends those later through the admin Form Builder UI, exactly
 * the "add a project type without rebuilding the form architecture"
 * requirement this whole feature is built around.
 */
class StartProjectFormSeeder extends Seeder
{
    public function run(): void
    {
        $form = Form::updateOrCreate(
            ['slug' => 'start-a-project'],
            [
                'name' => 'Start a Project',
                'description' => 'Client project-requirements intake.',
                'is_multistep' => true,
                'status' => 'active',
                'success_message' => "Thank you — we've received your project details and will be in touch shortly.",
                'notify_admin' => true,
                'send_confirmation' => true,
                'confirmation_subject' => "We've received your project request",
                'confirmation_message' => "Thanks for telling us about your project. Our team will review it and reach out with next steps shortly.",
                'recaptcha_enabled' => false,
            ]
        );

        $form->fields()->delete();
        $form->steps()->delete();

        $stepTitles = [
            'What are you building?',
            'About You',
            'Project Basics',
            'Project Details',
            'Branding & Content',
            'References & Notes',
        ];

        $steps = collect($stepTitles)->map(fn ($title, $i) => $form->steps()->create(['title' => $title, 'order' => $i]));
        $stepId = fn (int $i) => $steps[$i]->id;

        $order = 0;
        $create = function (array $field) use ($form, &$order) {
            $form->fields()->create([...$field, 'order' => $order++]);
        };

        // ---- Step 0: Project type ------------------------------------------------
        $create([
            'form_step_id' => $stepId(0),
            'type' => 'select',
            'name' => 'project_type',
            'label' => 'What do you want to build?',
            'options' => [
                ['label' => 'Business / Company Website', 'value' => 'business-website'],
                ['label' => 'E-commerce / Online Store', 'value' => 'ecommerce'],
                ['label' => 'Blog / News / Magazine Website', 'value' => 'blog-news'],
                ['label' => 'Portfolio / Personal Website', 'value' => 'portfolio'],
                ['label' => 'Landing Page / Campaign Website', 'value' => 'landing-page'],
                ['label' => 'Membership / Community Website', 'value' => 'membership-community'],
                ['label' => 'Booking / Appointment Website', 'value' => 'booking-appointment'],
                ['label' => 'Directory / Listing Website', 'value' => 'directory-listing'],
                ['label' => 'Educational / LMS Website', 'value' => 'educational-lms'],
                ['label' => 'Nonprofit / Organization Website', 'value' => 'nonprofit-organization'],
                ['label' => 'Web Application', 'value' => 'web-application'],
                ['label' => 'SaaS Platform', 'value' => 'saas-platform'],
                ['label' => 'Mobile Application', 'value' => 'mobile-application'],
                ['label' => 'Custom Software / Internal System', 'value' => 'custom-software'],
                ['label' => 'Marketplace Platform', 'value' => 'marketplace-platform'],
                ['label' => 'Other / Custom Project', 'value' => 'other-custom'],
            ],
            'validation' => $this->validation(required: true),
            'width' => 'full',
        ]);

        // ---- Step 1: Client info ---------------------------------------------------
        $create(['form_step_id' => $stepId(1), 'type' => 'text', 'name' => 'full_name', 'label' => 'Full Name', 'validation' => $this->validation(true), 'width' => 'half']);
        $create(['form_step_id' => $stepId(1), 'type' => 'text', 'name' => 'company_name', 'label' => 'Company / Organization Name', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['form_step_id' => $stepId(1), 'type' => 'email', 'name' => 'email', 'label' => 'Email Address', 'validation' => $this->validation(true), 'width' => 'half']);
        $create(['form_step_id' => $stepId(1), 'type' => 'phone', 'name' => 'phone', 'label' => 'Phone Number', 'validation' => $this->validation(), 'width' => 'half']);
        $create([
            'form_step_id' => $stepId(1), 'type' => 'select', 'name' => 'preferred_contact_method', 'label' => 'Preferred Contact Method',
            'options' => $this->opts(['Email', 'Phone', 'WhatsApp', 'Other']), 'validation' => $this->validation(), 'width' => 'half',
        ]);
        $create(['form_step_id' => $stepId(1), 'type' => 'text', 'name' => 'country', 'label' => 'Country', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['form_step_id' => $stepId(1), 'type' => 'text', 'name' => 'city', 'label' => 'City / Location', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['form_step_id' => $stepId(1), 'type' => 'url', 'name' => 'company_website', 'label' => 'Company Website (if one already exists)', 'validation' => $this->validation(), 'width' => 'half']);
        $create([
            'form_step_id' => $stepId(1), 'type' => 'repeater', 'name' => 'social_links', 'label' => 'Social Media Links',
            'help_text' => 'Add as many as you like.',
            'options' => [
                ['name' => 'platform', 'label' => 'Platform', 'type' => 'text', 'required' => false],
                ['name' => 'url', 'label' => 'URL', 'type' => 'url', 'required' => false],
            ],
            'validation' => $this->validation(), 'width' => 'full',
        ]);

        // ---- Step 2: Project basics -------------------------------------------------
        $create(['form_step_id' => $stepId(2), 'type' => 'text', 'name' => 'project_name', 'label' => 'Project Name', 'validation' => $this->validation(true), 'width' => 'half']);
        $create([
            'form_step_id' => $stepId(2), 'type' => 'select', 'name' => 'budget_range', 'label' => 'Budget Range',
            'options' => $this->opts(['Under GHS 5,000', 'GHS 5,000 – 15,000', 'GHS 15,000 – 40,000', 'GHS 40,000+', 'Not sure yet']),
            'validation' => $this->validation(), 'width' => 'half',
        ]);
        $create(['form_step_id' => $stepId(2), 'type' => 'textarea', 'name' => 'project_summary', 'label' => 'Project Summary', 'validation' => $this->validation(true)]);
        $create(['form_step_id' => $stepId(2), 'type' => 'textarea', 'name' => 'project_description', 'label' => 'Describe what you want to build', 'validation' => $this->validation()]);
        $create(['form_step_id' => $stepId(2), 'type' => 'text', 'name' => 'main_goal', 'label' => 'Main Goal of the Project', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['form_step_id' => $stepId(2), 'type' => 'text', 'name' => 'target_audience', 'label' => 'Target Audience', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['form_step_id' => $stepId(2), 'type' => 'text', 'name' => 'target_countries', 'label' => 'Target Country or Countries', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['form_step_id' => $stepId(2), 'type' => 'date', 'name' => 'expected_launch_date', 'label' => 'Expected Launch Date', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['form_step_id' => $stepId(2), 'type' => 'text', 'name' => 'preferred_technology', 'label' => 'Preferred Technology (if any)', 'validation' => $this->validation(), 'width' => 'half']);

        $create(['form_step_id' => $stepId(2), 'type' => 'checkbox', 'name' => 'has_domain', 'label' => 'Do you already have a domain?', 'help_text' => 'Do you already have a domain?', 'validation' => $this->validation(), 'width' => 'half']);
        $create([
            'form_step_id' => $stepId(2), 'type' => 'text', 'name' => 'domain_name', 'label' => 'Desired / Existing Domain Name', 'validation' => $this->validation(),
            'conditional_logic' => ['field' => 'has_domain', 'operator' => 'equals', 'value' => 'true'], 'width' => 'half',
        ]);
        $create(['form_step_id' => $stepId(2), 'type' => 'checkbox', 'name' => 'needs_domain_help', 'label' => 'Do you need KMD to assist with domain setup?', 'help_text' => 'Do you need KMD to assist with domain setup?', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['form_step_id' => $stepId(2), 'type' => 'checkbox', 'name' => 'needs_hosting_help', 'label' => 'Do you need KMD to assist with hosting?', 'help_text' => 'Do you need KMD to assist with hosting?', 'validation' => $this->validation(), 'width' => 'half']);

        $create(['form_step_id' => $stepId(2), 'type' => 'checkbox', 'name' => 'has_existing_site', 'label' => 'Do you already have an existing website or system?', 'help_text' => 'Do you already have an existing website or system?', 'validation' => $this->validation(), 'width' => 'full']);
        $create([
            'form_step_id' => $stepId(2), 'type' => 'url', 'name' => 'existing_site_url', 'label' => 'Existing Website / App URL', 'validation' => $this->validation(),
            'conditional_logic' => ['field' => 'has_existing_site', 'operator' => 'equals', 'value' => 'true'], 'width' => 'half',
        ]);
        $create([
            'form_step_id' => $stepId(2), 'type' => 'textarea', 'name' => 'replacement_reason', 'label' => 'Why are you replacing or improving the existing system?', 'validation' => $this->validation(),
            'conditional_logic' => ['field' => 'has_existing_site', 'operator' => 'equals', 'value' => 'true'], 'width' => 'half',
        ]);

        // ---- Step 3: Project-type-specific details ---------------------------------
        $this->businessWebsiteFields($create, $stepId(3));
        $this->ecommerceFields($create, $stepId(3));
        $this->blogFields($create, $stepId(3));
        $this->portfolioFields($create, $stepId(3));

        // ---- Step 4: Branding & content (shared) -----------------------------------
        $create(['form_step_id' => $stepId(4), 'type' => 'checkbox', 'name' => 'has_logo', 'label' => 'Do you have an existing logo?', 'help_text' => 'Do you have an existing logo?', 'validation' => $this->validation(), 'width' => 'half']);
        $create([
            'form_step_id' => $stepId(4), 'type' => 'multi_file', 'name' => 'logo_files', 'label' => 'Upload Logo Files', 'validation' => $this->fileValidation(['jpg', 'jpeg', 'png', 'svg', 'webp']),
            'conditional_logic' => ['field' => 'has_logo', 'operator' => 'equals', 'value' => 'true'], 'width' => 'half',
        ]);
        $create(['form_step_id' => $stepId(4), 'type' => 'text', 'name' => 'preferred_colors', 'label' => 'Preferred Colors', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['form_step_id' => $stepId(4), 'type' => 'text', 'name' => 'colors_to_avoid', 'label' => 'Colors to Avoid', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['form_step_id' => $stepId(4), 'type' => 'text', 'name' => 'preferred_style', 'label' => 'Preferred Style', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['form_step_id' => $stepId(4), 'type' => 'textarea', 'name' => 'design_notes', 'label' => 'Additional Design Notes', 'validation' => $this->validation()]);
        $create(['form_step_id' => $stepId(4), 'type' => 'checkbox', 'name' => 'has_content', 'label' => 'Do you already have website/app content?', 'help_text' => 'Do you already have website/app content?', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['form_step_id' => $stepId(4), 'type' => 'checkbox', 'name' => 'needs_copywriting', 'label' => 'Do you need copywriting help?', 'help_text' => 'Do you need copywriting help?', 'validation' => $this->validation(), 'width' => 'half']);
        $create([
            'form_step_id' => $stepId(4), 'type' => 'multi_file', 'name' => 'brand_content_files', 'label' => 'Brand Assets & Content Uploads',
            'help_text' => 'Logos, brand guidelines, images, videos, existing content — anything relevant.',
            'validation' => $this->fileValidation(['jpg', 'jpeg', 'png', 'webp', 'svg', 'pdf', 'doc', 'docx', 'mp4', 'mov']),
        ]);

        // ---- Step 5: References & final notes --------------------------------------
        $create([
            'form_step_id' => $stepId(5), 'type' => 'repeater', 'name' => 'reference_websites', 'label' => 'Reference Websites / Inspiration',
            'help_text' => 'Sites or apps you like (or don\'t) — add as many as help explain what you want.',
            'options' => [
                ['name' => 'name', 'label' => 'Website / App Name', 'type' => 'text', 'required' => false],
                ['name' => 'url', 'label' => 'URL', 'type' => 'url', 'required' => false],
                ['name' => 'likes', 'label' => 'What you like about it', 'type' => 'textarea', 'required' => false],
                ['name' => 'dislikes', 'label' => "What you don't like about it", 'type' => 'textarea', 'required' => false],
            ],
            'validation' => $this->validation(), 'width' => 'full',
        ]);
        $create(['form_step_id' => $stepId(5), 'type' => 'textarea', 'name' => 'additional_notes', 'label' => 'Anything else we should know?', 'validation' => $this->validation()]);
    }

    private function businessWebsiteFields(callable $create, int $stepId): void
    {
        $when = ['field' => 'project_type', 'operator' => 'equals', 'value' => 'business-website'];

        $create(['form_step_id' => $stepId, 'type' => 'text', 'name' => 'business_name', 'label' => 'Business Name', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'text', 'name' => 'business_industry', 'label' => 'Industry', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'textarea', 'name' => 'business_description', 'label' => 'Business Description', 'validation' => $this->validation(), 'conditional_logic' => $when]);
        $create(['form_step_id' => $stepId, 'type' => 'number', 'name' => 'business_year_established', 'label' => 'Year Established', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'text', 'name' => 'business_areas_served', 'label' => 'Areas / Countries Served', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create([
            'form_step_id' => $stepId, 'type' => 'checkbox_group', 'name' => 'website_purpose', 'label' => 'Website Purpose',
            'options' => $this->opts(['Generate leads', 'Showcase services', 'Increase credibility', 'Provide company information', 'Allow customers to contact us', 'Display products', 'Display a portfolio', 'Collect enquiries', 'Allow bookings', 'Sell services', 'Recruit employees', 'Other']),
            'validation' => $this->validation(), 'conditional_logic' => $when,
        ]);
        $create([
            'form_step_id' => $stepId, 'type' => 'checkbox_group', 'name' => 'website_pages', 'label' => 'Website Pages Needed',
            'options' => $this->opts(['Home', 'About Us', 'Services', 'Products', 'Portfolio', 'Blog', 'Contact', 'FAQ', 'Testimonials', 'Team', 'Careers', 'Pricing', 'Gallery', 'Downloads / Resources', 'Locations', 'Booking', 'Other']),
            'validation' => $this->validation(), 'conditional_logic' => $when,
        ]);
        $create([
            'form_step_id' => $stepId, 'type' => 'repeater', 'name' => 'services', 'label' => 'Services',
            'options' => [
                ['name' => 'name', 'label' => 'Service Name', 'type' => 'text', 'required' => true],
                ['name' => 'short_description', 'label' => 'Short Description', 'type' => 'text', 'required' => false],
                ['name' => 'full_description', 'label' => 'Full Description', 'type' => 'textarea', 'required' => false],
                ['name' => 'image', 'label' => 'Service Image', 'type' => 'file', 'required' => false],
                ['name' => 'price', 'label' => 'Price (optional)', 'type' => 'text', 'required' => false],
            ],
            'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'full',
        ]);
        $create([
            'form_step_id' => $stepId, 'type' => 'repeater', 'name' => 'team_members', 'label' => 'Team Members',
            'options' => [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true],
                ['name' => 'job_title', 'label' => 'Job Title', 'type' => 'text', 'required' => false],
                ['name' => 'bio', 'label' => 'Biography', 'type' => 'textarea', 'required' => false],
                ['name' => 'photo', 'label' => 'Profile Image', 'type' => 'file', 'required' => false],
            ],
            'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'full',
        ]);
        $create([
            'form_step_id' => $stepId, 'type' => 'repeater', 'name' => 'testimonials', 'label' => 'Testimonials',
            'options' => [
                ['name' => 'client_name', 'label' => 'Client Name', 'type' => 'text', 'required' => true],
                ['name' => 'company', 'label' => 'Company', 'type' => 'text', 'required' => false],
                ['name' => 'testimonial', 'label' => 'Testimonial', 'type' => 'textarea', 'required' => true],
                ['name' => 'client_image', 'label' => "Client Image (optional)", 'type' => 'file', 'required' => false],
            ],
            'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'full',
        ]);
    }

    private function ecommerceFields(callable $create, int $stepId): void
    {
        $when = ['field' => 'project_type', 'operator' => 'equals', 'value' => 'ecommerce'];

        $create(['form_step_id' => $stepId, 'type' => 'text', 'name' => 'store_name', 'label' => 'Store Name', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'text', 'name' => 'store_industry', 'label' => 'Industry', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'textarea', 'name' => 'store_description', 'label' => 'Store Description', 'validation' => $this->validation(), 'conditional_logic' => $when]);
        $create([
            'form_step_id' => $stepId, 'type' => 'checkbox_group', 'name' => 'product_types', 'label' => 'Type of Products',
            'options' => $this->opts(['Physical Products', 'Digital Products', 'Services', 'Mixed']),
            'validation' => $this->validation(), 'conditional_logic' => $when,
        ]);
        $create(['form_step_id' => $stepId, 'type' => 'number', 'name' => 'num_products_launch', 'label' => 'Number of Products at Launch', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'number', 'name' => 'num_categories', 'label' => 'Approx. Number of Categories', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create([
            'form_step_id' => $stepId, 'type' => 'repeater', 'name' => 'products', 'label' => 'Products',
            'help_text' => 'Add products individually, or skip this and upload a catalogue below.',
            'options' => [
                ['name' => 'name', 'label' => 'Product Name', 'type' => 'text', 'required' => true],
                ['name' => 'category', 'label' => 'Category', 'type' => 'text', 'required' => false],
                ['name' => 'short_description', 'label' => 'Short Description', 'type' => 'text', 'required' => false],
                ['name' => 'price', 'label' => 'Price', 'type' => 'number', 'required' => false],
                ['name' => 'sale_price', 'label' => 'Sale Price (optional)', 'type' => 'number', 'required' => false],
                ['name' => 'variations', 'label' => 'Variations (sizes, colors, etc.)', 'type' => 'text', 'required' => false],
                ['name' => 'stock_quantity', 'label' => 'Stock Quantity', 'type' => 'number', 'required' => false],
                ['name' => 'images', 'label' => 'Product Images', 'type' => 'multi_file', 'required' => false],
            ],
            'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'full',
        ]);
        $create([
            'form_step_id' => $stepId, 'type' => 'repeater', 'name' => 'product_categories', 'label' => 'Product Categories',
            'options' => [
                ['name' => 'category_name', 'label' => 'Category Name', 'type' => 'text', 'required' => true],
                ['name' => 'subcategories', 'label' => 'Subcategories', 'type' => 'text', 'required' => false],
            ],
            'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'full',
        ]);
        $create([
            'form_step_id' => $stepId, 'type' => 'multi_file', 'name' => 'product_catalogue_upload', 'label' => 'Upload Product Catalogue (CSV, Excel, or documents)',
            'validation' => $this->fileValidation(['csv', 'xls', 'xlsx', 'pdf', 'doc', 'docx']), 'conditional_logic' => $when,
        ]);
        $create([
            'form_step_id' => $stepId, 'type' => 'checkbox_group', 'name' => 'payment_methods', 'label' => 'Payment Methods Needed',
            'options' => $this->opts(['Card Payments', 'Mobile Money', 'Bank Transfer', 'PayPal', 'Stripe', 'Paystack', 'Other Local Provider', 'Cash on Delivery', 'Other']),
            'validation' => $this->validation(), 'conditional_logic' => $when,
        ]);
        $create([
            'form_step_id' => $stepId, 'type' => 'checkbox_group', 'name' => 'shipping_methods', 'label' => 'Shipping & Delivery',
            'options' => $this->opts(['Flat Rate Shipping', 'Location-based Shipping', 'Free Shipping', 'Pickup', 'Delivery Partner']),
            'validation' => $this->validation(), 'conditional_logic' => $when,
        ]);
        $create(['form_step_id' => $stepId, 'type' => 'text', 'name' => 'delivery_countries', 'label' => 'Delivery Countries / Regions', 'validation' => $this->validation(), 'conditional_logic' => $when]);
        $create([
            'form_step_id' => $stepId, 'type' => 'checkbox_group', 'name' => 'store_features', 'label' => 'Store Features',
            'options' => $this->opts(['Product Search', 'Product Filters', 'Wishlist', 'Product Reviews', 'Customer Accounts', 'Guest Checkout', 'Discount Codes', 'Gift Cards', 'Product Recommendations', 'Related Products', 'Abandoned Cart', 'Order Tracking', 'Inventory Management', 'Email Notifications', 'SMS Notifications', 'Multi-vendor Marketplace', 'Other']),
            'validation' => $this->validation(), 'conditional_logic' => $when,
        ]);
        $create([
            'form_step_id' => $stepId, 'type' => 'multi_file', 'name' => 'store_policy_uploads', 'label' => 'Store Policies (Privacy, Terms, Refund, Shipping, etc.)',
            'validation' => $this->fileValidation(['pdf', 'doc', 'docx']), 'conditional_logic' => $when,
        ]);
    }

    private function blogFields(callable $create, int $stepId): void
    {
        $when = ['field' => 'project_type', 'operator' => 'equals', 'value' => 'blog-news'];

        $create(['form_step_id' => $stepId, 'type' => 'text', 'name' => 'publication_name', 'label' => 'Publication Name', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'text', 'name' => 'publication_topic', 'label' => 'Main Topic / Niche', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'textarea', 'name' => 'publication_description', 'label' => 'Publication Description', 'validation' => $this->validation(), 'conditional_logic' => $when]);
        $create([
            'form_step_id' => $stepId, 'type' => 'select', 'name' => 'publishing_frequency', 'label' => 'Publishing Frequency',
            'options' => $this->opts(['Daily', 'Weekly', 'Monthly', 'Irregular']), 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half',
        ]);
        $create(['form_step_id' => $stepId, 'type' => 'number', 'name' => 'approx_existing_articles', 'label' => 'Approx. Number of Existing Articles', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create([
            'form_step_id' => $stepId, 'type' => 'repeater', 'name' => 'content_categories', 'label' => 'Content Categories',
            'options' => [['name' => 'category_name', 'label' => 'Category Name', 'type' => 'text', 'required' => true]],
            'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'full',
        ]);
        $create([
            'form_step_id' => $stepId, 'type' => 'repeater', 'name' => 'authors', 'label' => 'Authors',
            'options' => [
                ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true],
                ['name' => 'role', 'label' => 'Role', 'type' => 'text', 'required' => false],
                ['name' => 'bio', 'label' => 'Biography', 'type' => 'textarea', 'required' => false],
                ['name' => 'photo', 'label' => 'Profile Image', 'type' => 'file', 'required' => false],
            ],
            'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'full',
        ]);
        $create(['form_step_id' => $stepId, 'type' => 'checkbox', 'name' => 'has_existing_content', 'label' => 'Do you already have content?', 'help_text' => 'Do you already have content?', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'checkbox', 'name' => 'needs_content_migration', 'label' => 'Do you need content migration?', 'help_text' => 'Do you need content migration?', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'checkbox', 'name' => 'needs_content_creation', 'label' => 'Do you need KMD to assist with content creation?', 'help_text' => 'Do you need KMD to assist with content creation?', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'checkbox', 'name' => 'needs_scheduled_publishing', 'label' => 'Do you need scheduled publishing?', 'help_text' => 'Do you need scheduled publishing?', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create([
            'form_step_id' => $stepId, 'type' => 'checkbox_group', 'name' => 'blog_features', 'label' => 'Blog Features',
            'options' => $this->opts(['Categories', 'Tags', 'Search', 'Author Pages', 'Related Articles', 'Comments', 'Newsletter', 'Social Sharing', 'Featured Posts', 'Trending Posts', 'Most Popular Posts', 'Advertising Spaces', 'Membership Content', 'Other']),
            'validation' => $this->validation(), 'conditional_logic' => $when,
        ]);
        $create([
            'form_step_id' => $stepId, 'type' => 'multi_file', 'name' => 'content_uploads', 'label' => 'Existing Content Uploads (articles, docs, images, videos, exports)',
            'validation' => $this->fileValidation(['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp', 'mp4', 'mov', 'csv']), 'conditional_logic' => $when,
        ]);
    }

    private function portfolioFields(callable $create, int $stepId): void
    {
        $when = ['field' => 'project_type', 'operator' => 'equals', 'value' => 'portfolio'];

        $create(['form_step_id' => $stepId, 'type' => 'text', 'name' => 'portfolio_owner_name', 'label' => 'Name', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'text', 'name' => 'professional_title', 'label' => 'Professional Title', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'textarea', 'name' => 'short_intro', 'label' => 'Short Introduction', 'validation' => $this->validation(), 'conditional_logic' => $when]);
        $create(['form_step_id' => $stepId, 'type' => 'textarea', 'name' => 'long_bio', 'label' => 'Long Biography', 'validation' => $this->validation(), 'conditional_logic' => $when]);
        $create(['form_step_id' => $stepId, 'type' => 'text', 'name' => 'portfolio_skills', 'label' => 'Skills', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create(['form_step_id' => $stepId, 'type' => 'text', 'name' => 'portfolio_experience', 'label' => 'Experience', 'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'half']);
        $create([
            'form_step_id' => $stepId, 'type' => 'repeater', 'name' => 'portfolio_projects', 'label' => 'Portfolio Projects',
            'options' => [
                ['name' => 'title', 'label' => 'Project Title', 'type' => 'text', 'required' => true],
                ['name' => 'client_name', 'label' => 'Client Name (optional)', 'type' => 'text', 'required' => false],
                ['name' => 'category', 'label' => 'Project Category', 'type' => 'text', 'required' => false],
                ['name' => 'description', 'label' => 'Project Description', 'type' => 'textarea', 'required' => false],
                ['name' => 'technologies', 'label' => 'Technologies / Tools Used', 'type' => 'text', 'required' => false],
                ['name' => 'project_url', 'label' => 'Project URL', 'type' => 'url', 'required' => false],
                ['name' => 'project_date', 'label' => 'Project Date', 'type' => 'date', 'required' => false],
                ['name' => 'images', 'label' => 'Images', 'type' => 'multi_file', 'required' => false],
                ['name' => 'video', 'label' => 'Video (optional)', 'type' => 'file', 'required' => false],
            ],
            'validation' => $this->validation(), 'conditional_logic' => $when, 'width' => 'full',
        ]);
    }

    /** @return array{label: string, value: string}[] */
    private function opts(array $labels): array
    {
        return collect($labels)->map(fn ($l) => ['label' => $l, 'value' => \Illuminate\Support\Str::slug($l)])->all();
    }

    private function validation(bool $required = false): array
    {
        return ['required' => $required, 'min' => null, 'max' => null, 'file_types' => null, 'max_file_size_kb' => null];
    }

    private function fileValidation(array $types, bool $required = false): array
    {
        return ['required' => $required, 'min' => null, 'max' => null, 'file_types' => $types, 'max_file_size_kb' => 10240];
    }
}
