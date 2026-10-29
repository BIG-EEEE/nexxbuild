<?php

namespace App\Console\Commands;

use App\Enums\InquiryStatus;
use App\Enums\MilestoneStatus;
use App\Enums\ProjectAssignmentRole;
use App\Enums\ProjectStatus;
use App\Enums\RequestCategory;
use App\Enums\RequestPriority;
use App\Enums\RequestStatus;
use App\Models\Client;
use App\Models\ContactSubmission;
use App\Models\Media;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectAssignment;
use App\Models\ProjectMilestone;
use App\Models\ProjectRequest;
use App\Models\User;
use App\Services\Payments\DemoPaymentGateway;
use App\Support\Demo\DemoAccounts;
use App\Support\Demo\DemoMode;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Populates the CodeCanyon showcase (M17.2) with realistic, KMD-styled
 * business data — reusing every existing model/relationship exactly as a
 * real customer would use them, so the demo genuinely exercises the real
 * product rather than a parallel data set. Idempotent: every record is
 * upserted by a stable natural key, so running this again (e.g. from
 * `demo:reset`) refreshes rather than duplicates. A no-op outside demo
 * mode, same posture as `demo:accounts`.
 */
class SeedDemoContent extends Command
{
    protected $signature = 'demo:content';

    protected $description = 'Populate the live demo with realistic clients, projects, products, orders, inquiries, and blog content.';

    public function handle(): int
    {
        if (! DemoMode::enabled()) {
            $this->info('DEMO_MODE is not enabled — nothing to do.');

            return self::SUCCESS;
        }

        $this->call('demo:accounts');

        DB::transaction(function () {
            $clients = $this->seedClients();
            $this->seedProducts();
            $this->seedOrders();
            $this->seedProjects($clients);
            $this->seedInquiries($clients);
            $this->seedBlog();
            $this->seedMedia();
        });

        $this->info('Demo content seeded.');

        return self::SUCCESS;
    }

    /** @return array<string, Client> */
    private function seedClients(): array
    {
        $definitions = [
            'northgate-fintech' => ['name' => 'Northgate Fintech', 'email' => 'ops@northgatefintech.demo', 'phone' => '+233 30 274 1180'],
            'lumen-legal-partners' => ['name' => 'Lumen Legal Partners', 'email' => 'admin@lumenlegal.demo', 'phone' => '+233 24 118 6620'],
            'brightpath-academy' => ['name' => 'Brightpath Academy', 'email' => 'it@brightpathacademy.demo', 'phone' => '+233 20 442 9013'],
            'savanna-fresh-market' => ['name' => 'Savanna Fresh Market', 'email' => 'hello@savannafresh.demo', 'phone' => '+233 27 665 3390'],
            'harbor-view-hotel' => ['name' => 'Harbor View Hotel', 'email' => 'front.office@harborviewhotel.demo', 'phone' => '+233 26 501 7742'],
            'roots-and-relief' => ['name' => 'Roots & Relief Foundation', 'email' => 'contact@rootsandrelief.demo', 'phone' => '+233 55 809 2214'],
            'adom-digital' => ['name' => 'Adom Digital Ltd', 'email' => 'demo-client-company@kmdagency.demo', 'phone' => '+233 24 555 0142'],
        ];

        $clients = [];

        foreach ($definitions as $key => $data) {
            $clients[$key] = Client::query()->updateOrCreate(['email' => $data['email']], [
                'name' => $data['name'],
                'phone' => $data['phone'],
            ]);
        }

        return $clients;
    }

    private function seedProducts(): void
    {
        $categories = [
            'websites' => ProductCategory::query()->updateOrCreate(
                ['slug' => 'websites'],
                ['name' => 'Websites', 'description' => 'Marketing and business websites, built to launch fast.', 'is_active' => true, 'order' => 0],
            ),
            'ecommerce' => ProductCategory::query()->updateOrCreate(
                ['slug' => 'ecommerce'],
                ['name' => 'E-commerce', 'description' => 'Storefronts and checkout systems.', 'is_active' => true, 'order' => 1],
            ),
            'software' => ProductCategory::query()->updateOrCreate(
                ['slug' => 'software'],
                ['name' => 'Software', 'description' => 'Custom dashboards and internal tools.', 'is_active' => true, 'order' => 2],
            ),
        ];

        $products = [
            ['slug' => 'starter-business-website', 'name' => 'Starter Business Website', 'category' => 'websites', 'price' => 1800, 'sale' => null, 'featured' => false, 'image' => 'wordpress-development.jpg', 'desc' => 'A 5-page WordPress website with on-brand design, contact forms, and basic SEO — the fastest way for a small business to get a credible site live.'],
            ['slug' => 'growth-marketing-site', 'name' => 'Growth Marketing Site', 'category' => 'websites', 'price' => 3200, 'sale' => 2700, 'featured' => true, 'image' => 'digital-solutions.jpg', 'desc' => 'A larger multi-service marketing site with case studies, a blog, and conversion-focused landing pages — built for teams that are actively growing.'],
            ['slug' => 'saas-landing-page-kit', 'name' => 'SaaS Landing Page', 'category' => 'websites', 'price' => 1400, 'sale' => null, 'featured' => false, 'image' => 'ui-ux-design.jpg', 'desc' => 'A single, high-converting landing page for a SaaS product launch — pricing, feature breakdown, and a clear call to action.'],
            ['slug' => 'woocommerce-storefront', 'name' => 'WooCommerce Storefront', 'category' => 'ecommerce', 'price' => 4200, 'sale' => 3600, 'featured' => true, 'image' => 'woocommerce-ecommerce.jpg', 'desc' => 'A full WooCommerce storefront — product catalogue, cart, checkout, and payment integration, ready to take orders on day one.'],
            ['slug' => 'ecommerce-growth-package', 'name' => 'E-commerce Growth Package', 'category' => 'ecommerce', 'price' => 6500, 'sale' => null, 'featured' => false, 'image' => 'woocommerce-ecommerce.jpg', 'desc' => 'Ongoing storefront optimisation — abandoned cart recovery, upsell flows, and analytics wired up to guide what to build next.'],
            ['slug' => 'client-portal-platform', 'name' => 'Client Portal Platform', 'category' => 'software', 'price' => 9800, 'sale' => null, 'featured' => true, 'image' => 'custom-web-applications.jpg', 'desc' => 'A custom-built client portal — project tracking, file sharing, and billing in one place, tailored to how your agency actually works.'],
            ['slug' => 'internal-ops-dashboard', 'name' => 'Internal Ops Dashboard', 'category' => 'software', 'price' => 7200, 'sale' => 6100, 'featured' => false, 'image' => 'custom-web-applications.jpg', 'desc' => 'A internal dashboard pulling together operations data your team currently tracks across spreadsheets, in one live view.'],
            ['slug' => 'ai-support-assistant', 'name' => 'AI Support Assistant', 'category' => 'software', 'price' => 5400, 'sale' => null, 'featured' => false, 'image' => 'ai-systems-automation.jpg', 'desc' => 'An AI-powered assistant trained on your own docs, embedded on your site to answer customer questions instantly.'],
        ];

        foreach ($products as $i => $p) {
            Product::query()->updateOrCreate(['slug' => $p['slug']], [
                'name' => $p['name'],
                'short_description' => Str::limit($p['desc'], 100),
                'description' => $p['desc'],
                'product_category_id' => $categories[$p['category']]->id,
                'product_type' => 'digital',
                'featured_image' => '/images/services/'.$p['image'],
                'price' => $p['price'],
                'sale_price' => $p['sale'],
                'currency' => 'GHS',
                'is_active' => true,
                'is_featured' => $p['featured'],
                'purchase_enabled' => true,
                'order' => $i,
            ]);
        }
    }

    private function seedOrders(): void
    {
        $products = Product::query()->inRandomOrder()->limit(4)->get();

        if ($products->isEmpty()) {
            return;
        }

        $customers = [
            ['name' => 'Kojo Antwi', 'email' => 'kojo.antwi@example.demo'],
            ['name' => 'Abena Frimpong', 'email' => 'abena.frimpong@example.demo'],
            ['name' => 'Yaw Boadi', 'email' => 'yaw.boadi@example.demo'],
        ];

        foreach ($customers as $i => $customer) {
            $product = $products[$i % $products->count()];
            $unitPrice = (string) ($product->sale_price ?? $product->price);

            $order = Order::query()->updateOrCreate(
                ['customer_email' => $customer['email']],
                [
                    'order_number' => Order::generateOrderNumber(),
                    'customer_name' => $customer['name'],
                    'currency' => $product->currency,
                    'subtotal' => $unitPrice,
                    'discount_total' => '0.00',
                    'total' => $unitPrice,
                    'status' => 'completed',
                    'payment_status' => 'paid',
                    'payment_provider' => DemoPaymentGateway::PROVIDER,
                    'payment_reference' => 'DEMO-'.Str::upper(Str::random(10)),
                    'notes' => 'Demo order — no real payment was ever charged.',
                ],
            );

            OrderItem::query()->updateOrCreate(
                ['order_id' => $order->id, 'product_id' => $product->id],
                [
                    'product_name' => $product->name,
                    'unit_price' => $unitPrice,
                    'quantity' => 1,
                    'subtotal' => $unitPrice,
                ],
            );
        }
    }

    /** @param array<string, Client> $clients */
    private function seedProjects(array $clients): void
    {
        $pm = User::query()->where('email', DemoAccounts::find('project-manager')['email'])->first();
        $developer = User::query()->where('email', DemoAccounts::find('developer')['email'])->first();
        $clientUser = User::query()->where('email', DemoAccounts::find('client')['email'])->first();

        $definitions = [
            [
                'slug' => 'northgate-fintech-platform-refresh',
                'name' => 'Platform Refresh',
                'client' => 'northgate-fintech',
                'status' => ProjectStatus::Planning,
                'summary' => 'Rebuilding Northgate\'s customer dashboard around a clearer information architecture ahead of their next product launch.',
                'stages' => ['Discovery', 'Planning', 'Design', 'Development', 'Testing', 'Launch'],
                'doneThrough' => 0,
            ],
            [
                'slug' => 'lumen-legal-website-rebuild',
                'name' => 'Website Rebuild',
                'client' => 'lumen-legal-partners',
                'status' => ProjectStatus::Active,
                'summary' => 'A full website rebuild for Lumen Legal Partners — new practice-area pages, attorney profiles, and an intake form that routes leads to the right team.',
                'stages' => ['Discovery', 'Planning', 'Design', 'Development', 'Testing', 'Launch'],
                'doneThrough' => 2,
            ],
            [
                'slug' => 'brightpath-academy-parent-portal',
                'name' => 'Parent Portal',
                'client' => 'brightpath-academy',
                'status' => ProjectStatus::ClientApproval,
                'summary' => 'A parent-facing portal for Brightpath Academy — attendance, grades, and announcements in one place, awaiting sign-off on the final design pass.',
                'stages' => ['Discovery', 'Planning', 'Design', 'Development', 'Testing', 'Launch'],
                'doneThrough' => 3,
            ],
            [
                'slug' => 'savanna-fresh-market-storefront',
                'name' => 'Online Storefront',
                'client' => 'savanna-fresh-market',
                'status' => ProjectStatus::Review,
                'summary' => 'An online ordering storefront for Savanna Fresh Market, now in final QA ahead of launch.',
                'stages' => ['Discovery', 'Planning', 'Design', 'Development', 'Testing', 'Launch'],
                'doneThrough' => 4,
            ],
            [
                'slug' => 'harbor-view-hotel-booking-site',
                'name' => 'Booking Site',
                'client' => 'harbor-view-hotel',
                'status' => ProjectStatus::Completed,
                'summary' => 'A booking-focused website for Harbor View Hotel, connecting their existing reservation system to a faster, mobile-first front end.',
                'stages' => ['Discovery', 'Planning', 'Design', 'Development', 'Testing', 'Launch'],
                'doneThrough' => 6,
            ],
            [
                'slug' => 'roots-and-relief-donor-platform',
                'name' => 'Donor Platform',
                'client' => 'roots-and-relief',
                'status' => ProjectStatus::Completed,
                'summary' => 'A donor management and giving platform for Roots & Relief Foundation, replacing a spreadsheet-based process.',
                'stages' => ['Discovery', 'Planning', 'Design', 'Development', 'Testing', 'Launch'],
                'doneThrough' => 6,
            ],
            [
                'slug' => 'adom-digital-brand-site',
                'name' => 'Brand Site',
                'client' => 'adom-digital',
                'status' => ProjectStatus::Active,
                'summary' => 'A new brand site for Adom Digital, built alongside their in-house team — the project this demo account is attached to.',
                'stages' => ['Discovery', 'Planning', 'Design', 'Development', 'Testing', 'Launch'],
                'doneThrough' => 2,
            ],
        ];

        foreach ($definitions as $i => $def) {
            $client = $clients[$def['client']];

            $project = Project::query()->updateOrCreate(['slug' => $def['slug']], [
                'name' => $def['name'],
                'client_id' => $client->id,
                'status' => $def['status']->value,
                'start_date' => now()->subMonths(3),
                'is_public' => false,
                'summary' => $def['summary'],
                'overview' => $def['summary'],
                'order' => $i,
            ]);

            ProjectAssignment::query()->updateOrCreate(
                ['project_id' => $project->id, 'user_id' => $pm->id],
                ['role' => ProjectAssignmentRole::Manager->value],
            );
            ProjectAssignment::query()->updateOrCreate(
                ['project_id' => $project->id, 'user_id' => $developer->id],
                ['role' => ProjectAssignmentRole::Developer->value],
            );

            foreach ($def['stages'] as $index => $stage) {
                $status = match (true) {
                    $index < $def['doneThrough'] => MilestoneStatus::Complete,
                    $index === $def['doneThrough'] && $def['status'] === ProjectStatus::ClientApproval => MilestoneStatus::Review,
                    $index === $def['doneThrough'] => MilestoneStatus::InProgress,
                    default => MilestoneStatus::Upcoming,
                };

                ProjectMilestone::query()->updateOrCreate(
                    ['project_id' => $project->id, 'title' => $stage],
                    [
                        'description' => "The {$stage} phase of {$def['name']}.",
                        'status' => $status->value,
                        'order' => $index,
                        'due_date' => now()->addWeeks($index * 2 - 4),
                        'completed_date' => $status === MilestoneStatus::Complete ? now()->subWeeks((6 - $index) * 2) : null,
                        'client_visible' => true,
                        'requires_client_approval' => $stage === 'Launch',
                    ],
                );
            }

            if (in_array($def['status'], [ProjectStatus::Active, ProjectStatus::ClientApproval, ProjectStatus::Review], true)) {
                ProjectRequest::query()->updateOrCreate(
                    ['project_id' => $project->id, 'title' => "Approve homepage design for {$def['name']}"],
                    [
                        'requested_by' => $pm->id,
                        'assigned_to' => $clientUser?->id,
                        'description' => 'Please review the attached homepage design and let us know if it\'s good to move forward with development.',
                        'category' => RequestCategory::Approval->value,
                        'status' => $def['status'] === ProjectStatus::ClientApproval ? RequestStatus::AwaitingClient->value : RequestStatus::Resolved->value,
                        'priority' => RequestPriority::Normal->value,
                    ],
                );
            }

            ProjectActivity::query()->firstOrCreate(
                ['project_id' => $project->id, 'type' => ProjectActivity::PROJECT_CREATED],
                ['causer_id' => $pm->id, 'description' => "{$def['name']} was created."],
            );
        }
    }

    /** @param array<string, Client> $clients */
    private function seedInquiries(array $clients): void
    {
        $pipeline = [
            ['name' => 'Nana Yeboah', 'email' => 'nana.yeboah@inbound.demo', 'company' => 'Coastline Freight Co.', 'status' => InquiryStatus::New, 'message' => 'We need a new company website — currently just a Facebook page. Can you send over pricing for something similar to what you\'ve built for other logistics clients?'],
            ['name' => 'Esi Danquah', 'email' => 'esi.danquah@inbound.demo', 'company' => 'Danquah & Co Accounting', 'status' => InquiryStatus::Reviewing, 'message' => 'Looking for a client portal where our accounting clients can upload documents securely. Do you build things like this?'],
            ['name' => 'Ibrahim Sulley', 'email' => 'ibrahim.sulley@inbound.demo', 'company' => 'Sulley Motors', 'status' => InquiryStatus::Contacted, 'message' => 'Interested in an e-commerce site for spare parts. We spoke briefly last week — following up to get a proposal.'],
            ['name' => 'Priscilla Owusu', 'email' => 'priscilla.owusu@inbound.demo', 'company' => 'Owusu Wellness Studio', 'status' => InquiryStatus::Proposal, 'message' => 'Thanks for the proposal — reviewing internally with my business partner this week.'],
            ['name' => 'Kwame Darko', 'email' => 'kwame.darko@inbound.demo', 'company' => 'Darko Real Estate', 'status' => InquiryStatus::Lost, 'message' => 'We decided to go with an in-house solution for now — appreciate the detailed proposal though.'],
        ];

        foreach ($pipeline as $entry) {
            $submission = ContactSubmission::query()->updateOrCreate(['email' => $entry['email']], [
                'name' => $entry['name'],
                'company' => $entry['company'],
                'message' => $entry['message'],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'demo-seed',
            ]);

            // status/handled_at/converted_client_id are deliberately not
            // mass-assignable on this model (admin state transitions only)
            // — set directly here, same as the real conversion flow does.
            $submission->forceFill([
                'status' => $entry['status']->value,
                'handled_at' => $entry['status'] === InquiryStatus::New ? null : now()->subDays(3),
            ])->save();
        }

        $won = ContactSubmission::query()->updateOrCreate(
            ['email' => 'won.lead@inbound.demo'],
            [
                'name' => 'Adjoa Sarpong',
                'company' => 'Savanna Fresh Market',
                'message' => 'Ready to move forward with the online storefront project we discussed.',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'demo-seed',
            ],
        );

        $won->forceFill([
            'status' => InquiryStatus::Won->value,
            'handled_at' => now()->subMonths(2),
            'converted_client_id' => $clients['savanna-fresh-market']->id,
        ])->save();
    }

    private function seedBlog(): void
    {
        $category = PostCategory::query()->updateOrCreate(
            ['slug' => 'agency-notes'],
            ['name' => 'Agency Notes', 'description' => 'Notes on how we build, ship, and run client work.'],
        );

        $tags = collect(['Web Design', 'E-commerce', 'Case Study', 'Process'])
            ->mapWithKeys(fn ($name) => [$name => PostTag::query()->updateOrCreate(
                ['slug' => (string) Str::slug($name)],
                ['name' => $name],
            )]);

        $author = User::query()->where('email', DemoAccounts::find('super-admin')['email'])->first();

        $posts = [
            [
                'slug' => 'what-we-check-before-a-website-launch',
                'title' => 'What We Check Before Every Website Launch',
                'excerpt' => 'A launch checklist only means something if it catches real problems. Here\'s what we actually verify before flipping a client site live.',
                'image' => 'digital-solutions.jpg',
                'tags' => ['Process', 'Web Design'],
                'blocks' => [
                    ['type' => 'heading', 'data' => ['level' => 2, 'text' => 'Launch day isn\'t the finish line']],
                    ['type' => 'paragraph', 'data' => ['html' => '<p>Most launch problems are invisible until a real visitor hits them — a broken contact form, a redirect loop, an image that never made it off staging. Our checklist exists to catch those before a client\'s customers do.</p>']],
                    ['type' => 'callout', 'data' => ['variant' => 'info', 'html' => '<p>We run this same checklist whether the site is a five-page brochure or a full e-commerce rebuild.</p>']],
                    ['type' => 'heading', 'data' => ['level' => 2, 'text' => 'The five checks that catch the most problems']],
                    ['type' => 'list', 'data' => ['style' => 'numbered', 'items' => ['Forms actually deliver to the right inbox', 'Every internal link resolves — no leftover staging URLs', 'Analytics and the pixel are firing on the live domain, not staging', 'SSL is valid and HTTP redirects to HTTPS everywhere', 'Mobile checkout/contact flow tested on a real device, not just DevTools']]],
                    ['type' => 'quote', 'data' => ['text' => 'A launch checklist is only as good as the last time it caught something.', 'attribution' => 'Internal engineering note']],
                    ['type' => 'paragraph', 'data' => ['html' => '<p>None of this is exotic — it\'s just the difference between a site that looks done and a site that survives contact with real traffic.</p>']],
                ],
            ],
            [
                'slug' => 'choosing-between-a-landing-page-and-a-full-site',
                'title' => 'Landing Page or Full Website? How We Help Clients Decide',
                'excerpt' => 'Not every business needs a ten-page website on day one. Here\'s the framework we walk clients through before scoping anything.',
                'image' => 'ui-ux-design.jpg',
                'tags' => ['Web Design', 'Process'],
                'blocks' => [
                    ['type' => 'paragraph', 'data' => ['html' => '<p>The most expensive website mistake isn\'t a bad design — it\'s the wrong scope. A single landing page that\'s laser-focused on one offer often outperforms a sprawling site nobody finishes reading.</p>']],
                    ['type' => 'heading', 'data' => ['level' => 2, 'text' => 'When a landing page is the right call']],
                    ['type' => 'list', 'data' => ['style' => 'bullet', 'items' => ['You\'re validating a single new offer or product', 'You have one clear conversion goal (demo request, waitlist, purchase)', 'You need to launch in days, not months']]],
                    ['type' => 'divider', 'data' => []],
                    ['type' => 'heading', 'data' => ['level' => 2, 'text' => 'When a full site earns its complexity']],
                    ['type' => 'paragraph', 'data' => ['html' => '<p>Multiple services, a hiring pipeline, a blog that needs to rank — these all justify the extra structure. The test we use: can you name what each additional page is for? If not, it probably shouldn\'t exist yet.</p>']],
                    ['type' => 'faq', 'data' => ['items' => [['question' => 'Can a landing page grow into a full site later?', 'answer' => 'Yes — we design landing pages on the same design system as our full builds specifically so this expansion doesn\'t mean starting over.']]]],
                ],
            ],
            [
                'slug' => 'inside-a-woocommerce-storefront-build',
                'title' => 'Inside a WooCommerce Storefront Build, Start to Finish',
                'excerpt' => 'A behind-the-scenes look at how we scope, build, and launch an e-commerce storefront — using a recent project as the walkthrough.',
                'image' => 'woocommerce-ecommerce.jpg',
                'tags' => ['E-commerce', 'Case Study'],
                'blocks' => [
                    ['type' => 'heading', 'data' => ['level' => 2, 'text' => 'The brief']],
                    ['type' => 'paragraph', 'data' => ['html' => '<p>A local retailer needed to move from in-person-only sales to a proper online storefront — product catalogue, cart, and a payment flow customers would actually trust.</p>']],
                    ['type' => 'image_text', 'data' => ['image' => '/images/services/woocommerce-ecommerce.jpg', 'imageAlt' => 'WooCommerce storefront catalogue', 'imagePosition' => 'right', 'heading' => 'Catalogue first, checkout second', 'html' => '<p>We built the product catalogue and category structure before touching checkout — getting the browsing experience right shapes every decision that follows.</p>', 'ctaLabel' => null, 'ctaUrl' => null]],
                    ['type' => 'table', 'data' => ['headers' => ['Phase', 'Duration', 'Deliverable'], 'rows' => [['Discovery', '1 week', 'Sitemap + catalogue structure'], ['Build', '3 weeks', 'Storefront + checkout'], ['QA', '1 week', 'Cross-device testing'], ['Launch', '2 days', 'Go-live + monitoring']]]],
                    ['type' => 'paragraph', 'data' => ['html' => '<p>The result: a storefront that took orders from day one, with a catalogue structure flexible enough to grow past the initial product range.</p>']],
                    ['type' => 'related_products', 'data' => ['product_ids' => 'woocommerce-storefront,ecommerce-growth-package']],
                ],
            ],
            [
                'slug' => 'why-we-build-client-portals-instead-of-email-threads',
                'title' => 'Why We Build Client Portals Instead of Managing Projects by Email',
                'excerpt' => 'Email is where project context goes to die. Here\'s why every KMD engagement gets a real client portal from day one.',
                'image' => 'custom-web-applications.jpg',
                'tags' => ['Process', 'Case Study'],
                'blocks' => [
                    ['type' => 'paragraph', 'data' => ['html' => '<p>Ask any agency where a project\'s history actually lives, and the honest answer is usually "scattered across three email threads and a Slack channel." That\'s not a client problem — it\'s a process problem.</p>']],
                    ['type' => 'heading', 'data' => ['level' => 2, 'text' => 'What a portal replaces']],
                    ['type' => 'list', 'data' => ['style' => 'bullet', 'items' => ['"Can you resend that file?" — every file lives in one place, permanently', '"What\'s the status?" — milestones show real progress, not a guess', '"Did you see my email?" — requests have a status, not a inbox to get lost in']]],
                    ['type' => 'video', 'data' => ['provider' => 'youtube', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'caption' => 'A quick walkthrough of what a client sees inside their project portal.']],
                    ['type' => 'callout', 'data' => ['variant' => 'success', 'html' => '<p>Clients consistently tell us the portal is the thing they didn\'t know they needed until they had it.</p>']],
                    ['type' => 'related_projects', 'data' => ['project_ids' => 'harbor-view-hotel-booking-site']],
                ],
            ],
        ];

        foreach ($posts as $i => $post) {
            $content = collect($post['blocks'])
                ->map(fn (array $block) => ['id' => (string) Str::uuid(), 'type' => $block['type'], 'data' => $this->resolveRelatedIds($block['type'], $block['data'])])
                ->all();

            $record = Post::query()->updateOrCreate(['slug' => $post['slug']], [
                'title' => $post['title'],
                'excerpt' => $post['excerpt'],
                'content' => $content,
                'post_category_id' => $category->id,
                'author_id' => $author->id,
                'featured_image' => '/images/services/'.$post['image'],
                'status' => 'published',
                'published_at' => now()->subWeeks(count($posts) - $i)->subDays($i),
                'is_featured' => $i === 0,
                'reading_time' => max(3, (int) round(str_word_count(json_encode($content)) / 200)),
            ]);

            $record->tags()->sync(collect($post['tags'])->map(fn ($name) => $tags[$name]->id));

            $record->seo()->updateOrCreate([], [
                'title' => $post['title'],
                'description' => $post['excerpt'],
                'og_image' => $record->featured_image,
                'robots' => 'index,follow',
            ]);
        }
    }

    /**
     * The `related_products`/`related_projects` blocks above are authored
     * with comma-separated slugs for readability — resolved here into the
     * real numeric IDs BlockHydrator actually expects, once the referenced
     * products/projects exist (seedProducts/seedProjects both run earlier
     * in handle()).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function resolveRelatedIds(string $type, array $data): array
    {
        return match ($type) {
            'related_products' => ['product_ids' => Product::query()
                ->whereIn('slug', explode(',', $data['product_ids']))
                ->pluck('id')->all()],
            'related_projects' => ['project_ids' => Project::query()
                ->whereIn('slug', explode(',', $data['project_ids']))
                ->pluck('id')->all()],
            default => $data,
        };
    }

    /**
     * Populates the M6 Media Library with the app's own real, already-
     * bundled photography (the same service images used on the live
     * marketing site) rather than any stock/placeholder imagery — real
     * files copied onto the `public` disk exactly the way a genuine
     * upload would land, so the library looks and behaves like a real
     * customer's, not a parallel demo-only asset store.
     */
    private function seedMedia(): void
    {
        $uploader = User::query()->where('email', DemoAccounts::find('super-admin')['email'])->first();

        $sources = [
            'services/wordpress-development.jpg' => 'WordPress development',
            'services/woocommerce-ecommerce.jpg' => 'WooCommerce e-commerce storefront',
            'services/ui-ux-design.jpg' => 'UI/UX design work',
            'services/custom-web-applications.jpg' => 'Custom web application',
            'services/digital-solutions.jpg' => 'Digital solutions',
            'services/ai-systems-automation.jpg' => 'AI systems and automation',
        ];

        foreach ($sources as $relative => $altText) {
            $sourcePath = public_path('images/'.$relative);

            if (! is_file($sourcePath)) {
                continue;
            }

            $filename = Str::slug(pathinfo($relative, PATHINFO_FILENAME)).'.jpg';
            $storagePath = 'media/'.$filename;

            if (! Storage::disk('public')->exists($storagePath)) {
                Storage::disk('public')->put($storagePath, file_get_contents($sourcePath));
            }

            $dimensions = @getimagesize($sourcePath);

            Media::query()->updateOrCreate(['path' => '/storage/'.$storagePath], [
                'disk' => 'public',
                'filename' => $filename,
                'original_filename' => basename($relative),
                'mime_type' => 'image/jpeg',
                'size' => filesize($sourcePath),
                'width' => $dimensions[0] ?? null,
                'height' => $dimensions[1] ?? null,
                'alt_text' => $altText,
                'title' => $altText,
                'uploaded_by' => $uploader->id,
            ]);
        }
    }
}
