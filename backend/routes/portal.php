<?php

use App\Http\Controllers\Portal\Admin\AnalyticsController;
use App\Http\Controllers\Portal\Admin\BlogAdminController;
use App\Http\Controllers\Portal\Admin\ClientController;
use App\Http\Controllers\Portal\Admin\CommerceController;
use App\Http\Controllers\Portal\Admin\CommunicationsController;
use App\Http\Controllers\Portal\Admin\ContactSubmissionController;
use App\Http\Controllers\Portal\Admin\DocumentPreviewController;
use App\Http\Controllers\Portal\Admin\EmailLogController;
use App\Http\Controllers\Portal\Admin\EmailSettingController;
use App\Http\Controllers\Portal\Admin\EmailTemplateController;
use App\Http\Controllers\Portal\Admin\FaqController;
use App\Http\Controllers\Portal\Admin\FormController;
use App\Http\Controllers\Portal\Admin\FormSubmissionController;
use App\Http\Controllers\Portal\Admin\GoogleAuthSettingController;
use App\Http\Controllers\Portal\Admin\HomepageSettingController;
use App\Http\Controllers\Portal\Admin\LicenseController;
use App\Http\Controllers\Portal\Admin\MarqueeImageController;
use App\Http\Controllers\Portal\Admin\MediaController;
use App\Http\Controllers\Portal\Admin\NavigationItemController;
use App\Http\Controllers\Portal\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Portal\Admin\PageController;
use App\Http\Controllers\Portal\Admin\PaymentSettingController;
use App\Http\Controllers\Portal\Admin\PlatformController;
use App\Http\Controllers\Portal\Admin\PostCategoryController;
use App\Http\Controllers\Portal\Admin\PostController;
use App\Http\Controllers\Portal\Admin\PostTagController;
use App\Http\Controllers\Portal\Admin\PricingCategoryController;
use App\Http\Controllers\Portal\Admin\PricingFeatureController;
use App\Http\Controllers\Portal\Admin\PricingPlanController;
use App\Http\Controllers\Portal\Admin\PricingPlanFeatureController;
use App\Http\Controllers\Portal\Admin\PricingSettingController;
use App\Http\Controllers\Portal\Admin\PricingWorkspaceController;
use App\Http\Controllers\Portal\Admin\ProductCategoryController;
use App\Http\Controllers\Portal\Admin\ProductController;
use App\Http\Controllers\Portal\Admin\ProjectAssignmentController;
use App\Http\Controllers\Portal\Admin\ProjectCategoryController;
use App\Http\Controllers\Portal\Admin\ProjectController;
use App\Http\Controllers\Portal\Admin\ProjectFileController;
use App\Http\Controllers\Portal\Admin\ProjectMediaController;
use App\Http\Controllers\Portal\Admin\ProjectMilestoneController;
use App\Http\Controllers\Portal\Admin\ProjectRequestController;
use App\Http\Controllers\Portal\Admin\ProjectSectionController;
use App\Http\Controllers\Portal\Admin\ProjectWorkspaceController;
use App\Http\Controllers\Portal\Admin\RecaptchaSettingController;
use App\Http\Controllers\Portal\Admin\SeoController;
use App\Http\Controllers\Portal\Admin\ServiceController;
use App\Http\Controllers\Portal\Admin\SiteSettingController;
use App\Http\Controllers\Portal\Admin\SmsSettingController;
use App\Http\Controllers\Portal\Admin\SocialLinkController;
use App\Http\Controllers\Portal\Admin\StatusAdminController;
use App\Http\Controllers\Portal\Admin\StatusIncidentController;
use App\Http\Controllers\Portal\Admin\SystemHealthController;
use App\Http\Controllers\Portal\Admin\TeamController;
use App\Http\Controllers\Portal\Admin\TechnologyController;
use App\Http\Controllers\Portal\Admin\TestimonialController;
use App\Http\Controllers\Portal\Admin\TrustItemController;
use App\Http\Controllers\Portal\Admin\UpdateController;
use App\Http\Controllers\Portal\Admin\WebsiteManagerController;
use App\Http\Controllers\Portal\Client\MilestoneApprovalController;
use App\Http\Controllers\Portal\Client\ProjectController as ClientProjectController;
use App\Http\Controllers\Portal\Client\ProjectSubmissionController;
use App\Http\Controllers\Portal\Client\RequestController as ClientRequestController;
use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\MyWorkController;
use App\Http\Controllers\Portal\NotificationController;
use App\Http\Controllers\Portal\OnboardingController;
use App\Http\Controllers\Portal\OrderController;
use App\Http\Controllers\Portal\ProfileController;
use App\Http\Controllers\Portal\ContentDashboardController;
use App\Http\Controllers\Portal\Admin\RedirectController;
use App\Http\Controllers\Portal\ProjectFileDownloadController;
use App\Http\Controllers\Portal\ProjectMessageController;
use App\Http\Controllers\Portal\SearchController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', EnsureUserIsActive::class])->prefix('portal')->name('portal.')->group(function () {
    // NexxBuild headless mode shows the content dashboard; the KMD operations dashboard is not part of it.
    Route::get('/', config('cms.headless') ? ContentDashboardController::class : DashboardController::class)->name('dashboard');

    Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding');
    Route::post('onboarding', [OnboardingController::class, 'complete'])->name('onboarding.complete');

    // Shared between admin and client — authorization happens per-project
    // inside the FormRequest (ProjectMessagePolicy::createOn), not via
    // route middleware, since either audience may legitimately post here.
    Route::post('projects/{project}/messages', [ProjectMessageController::class, 'store'])
        ->name('projects.messages.store');

    // Files live on the private `local` disk — this is the only path to
    // their bytes, policy-checked per request (M8 §16/§17).
    Route::get('files/{project_file}/download', ProjectFileDownloadController::class)
        ->name('files.download');

    // In-app notifications — every portal role (M8 §22).
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Search (M12.1) — data endpoint for the search modal only, every
    // portal role, scoped inside PortalSearchService itself rather than by
    // a route-level permission, since a Client and a Super Admin both
    // legitimately search, just over different data.
    Route::get('search-api', [SearchController::class, 'results'])->name('search.results');

    // "My orders" (M11 §22) — scoped entirely to the signed-in user's own
    // purchases, so no permission gate; the query itself never returns
    // anyone else's order. The single-order view stays policy-gated
    // (OrderPolicy::view) rather than route-scoped, since a route
    // constraint can't express "this order belongs to me."
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');

    // Shared account settings — every portal role, not client-only.
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // "What is assigned to me?" (M9 §6) — scoped entirely to the signed-in
    // user's own project assignments, so no permission gate is needed at
    // the route level; the controller itself rejects clients.
    Route::get('my-work', MyWorkController::class)->name('my-work');

    // The M9 operational workspace — no `permission:` middleware here on
    // purpose. `ProjectPolicy::viewOperations` decides per request: every
    // `manage-all-projects` holder gets in, and so does a Developer who's
    // actually on the project's team, which a route-level permission gate
    // could never express (M9 §4).
    Route::get('admin/projects/{project}', [ProjectWorkspaceController::class, 'show'])->name('admin.projects.show');
    Route::patch('admin/projects/{project}/milestones/{milestone}/status', [ProjectMilestoneController::class, 'updateStatus'])
        ->name('admin.projects.milestones.status');

    // Uploading (not deleting) is relaxed to assigned staff too
    // (ProjectFilePolicy::createOn) — same reasoning, kept at its
    // original path so the existing admin Files tab needs no change.
    Route::post('admin/website/projects/{project}/files', [ProjectFileController::class, 'store'])
        ->name('admin.website.projects.files.store');

    // A single request's triage page/action — reachable by `manage-all-
    // projects` holders on any request, or by staff assigned to the
    // request's project (ProjectRequestPolicy::manage). The cross-project
    // triage *queue* below stays permission-gated; an individual request
    // does not, for the same Developer-assignment reason as the workspace.
    Route::get('admin/requests/{project_request}', [ProjectRequestController::class, 'show'])->name('admin.requests.show');
    Route::put('admin/requests/{project_request}', [ProjectRequestController::class, 'update'])->name('admin.requests.update');

    // Client-facing routes. No `role:` route middleware here (this app
    // deliberately checks permissions, never role-name strings, in route
    // middleware — see RolePermissionSeeder) — each controller guards
    // itself with `isClient()` and every resource is additionally scoped
    // by policy (ProjectPolicy::viewAsClient etc), so a non-client hitting
    // these URLs gets a 403 or an empty list, never someone else's data.
    Route::get('projects', [ClientProjectController::class, 'index'])->name('projects.index');
    Route::get('projects/{project}', [ClientProjectController::class, 'show'])->name('projects.show');
    Route::post('projects/{project}/requests', [ClientRequestController::class, 'store'])->name('projects.requests.store');

    Route::get('requests', [ClientRequestController::class, 'index'])->name('requests.index');
    Route::get('requests/{project_request}', [ClientRequestController::class, 'show'])->name('requests.show');

    Route::get('project-submissions', [ProjectSubmissionController::class, 'index'])->name('project-submissions.index');
    Route::get('project-submissions/{submission}', [ProjectSubmissionController::class, 'show'])->name('project-submissions.show');

    Route::post('milestones/{milestone}/approval', [MilestoneApprovalController::class, 'store'])
        ->name('milestones.approval');

    // Clients — gated on the weaker `view-clients` permission at the route
    // level; ClientPolicy enforces `manage-clients` for the mutating
    // actions (create/update/invite), same belt+suspenders pattern as the
    // rest of this file.
    Route::middleware('permission:view-clients')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            // Declared ahead of the `clients/{client}` resource route so
            // "export" is never swallowed by the wildcard (M12 §3).
            Route::get('clients-export', [ClientController::class, 'export'])->name('clients.export');
            Route::resource('clients', ClientController::class)->only(['index', 'show', 'store', 'update']);
            Route::post('clients/{client}/invite', [ClientController::class, 'invite'])->name('clients.invite');

            Route::get('inquiries', [ContactSubmissionController::class, 'index'])->name('inquiries.index');
            Route::get('inquiries-export', [ContactSubmissionController::class, 'export'])->name('inquiries.export');
            Route::post('inquiries/{contact_submission}/handle', [ContactSubmissionController::class, 'markHandled'])->name('inquiries.handle');
            Route::put('inquiries/{contact_submission}/status', [ContactSubmissionController::class, 'updateStatus'])->name('inquiries.status');
            Route::post('inquiries/{contact_submission}/convert', [ContactSubmissionController::class, 'convert'])->name('inquiries.convert');
        });

    // Project operations — milestones/files/requests triage. Gated on
    // `manage-all-projects`, distinct from the `manage-website` group that
    // governs the case-study/CMS side of the same Project model (M8 §23).
    // The cross-project requests *queue* stays here (a Developer must never
    // see every client's requests) — the show/update for one request and
    // the file upload live in the general auth group above instead, since
    // an assigned Developer needs those without the wider permission.
    Route::middleware('permission:manage-all-projects')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('requests', [ProjectRequestController::class, 'index'])->name('requests.index');

            // The M10 operational "Projects" list — distinct from the
            // manage-website-gated Portfolio/CMS index below, and from the
            // single-project workspace route above (which a Developer can
            // also reach once assigned).
            Route::get('projects', [ProjectWorkspaceController::class, 'index'])->name('projects.index');

            Route::prefix('website/projects/{project}')->name('website.projects.')->group(function () {
                Route::post('milestones', [ProjectMilestoneController::class, 'store'])->name('milestones.store');
                Route::put('milestones/{milestone}', [ProjectMilestoneController::class, 'update'])->name('milestones.update');
                Route::delete('milestones/{milestone}', [ProjectMilestoneController::class, 'destroy'])->name('milestones.destroy');
                Route::post('milestones-reorder', [ProjectMilestoneController::class, 'reorder'])->name('milestones.reorder');

                Route::delete('files/{project_file}', [ProjectFileController::class, 'destroy'])->name('files.destroy');

                // Team assignments (M9 §5) — read happens via the
                // workspace page (viewOperations); mutation stays with
                // whoever can already manage-all-projects.
                Route::post('assignments', [ProjectAssignmentController::class, 'store'])->name('assignments.store');
                Route::delete('assignments/{assignment}', [ProjectAssignmentController::class, 'destroy'])->name('assignments.destroy');
            });
        });

    // Same `manage-website` gate as the CMS group below — Media is a
    // content tool every content-managing role needs (M6 §15 judgment
    // call), just addressed at /portal/admin/media per the M6 brief
    // rather than nested under /admin/website.
    Route::middleware('permission:manage-website')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::resource('media', MediaController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::get('media-picker', [MediaController::class, 'picker'])->name('media.picker');
            Route::post('media-picker/upload', [MediaController::class, 'pickerUpload'])->name('media.picker-upload');
            Route::get('media-capabilities', [MediaController::class, 'capabilities'])->name('media.capabilities');
            Route::post('media/{medium}/reprocess', [MediaController::class, 'reprocess'])->name('media.reprocess');

            // The M10 Website Manager hub — an entry point over the
            // existing M6 systems below, not a new CMS of its own.
            Route::get('website-manager', [WebsiteManagerController::class, 'index'])->name('website-manager');
        });

    // Platform identity — branding, contact defaults, SEO defaults, social
    // links, navigation. `manage-settings` (Super Admin only), distinct
    // from `manage-website` — a content-managing Admin can upload media or
    // publish a project but shouldn't be able to change the site's name or
    // its footer contact details (M6 §15).
    Route::middleware('permission:manage-settings')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('settings', [SiteSettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [SiteSettingController::class, 'update'])->name('settings.update');
            // SEO & AI-search health check, and the AI training-crawler switch.
            Route::get('seo', [SeoController::class, 'index'])->name('seo.index');
            Route::put('seo', [SeoController::class, 'update'])->name('seo.update');

            Route::prefix('settings')->name('settings.')->group(function () {
                Route::resource('social-links', SocialLinkController::class)->only(['index', 'store', 'update', 'destroy']);
                Route::post('social-links-reorder', [SocialLinkController::class, 'reorder'])->name('social-links.reorder');
            });

            Route::resource('navigation', NavigationItemController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::post('navigation-reorder', [NavigationItemController::class, 'reorder'])->name('navigation.reorder');

            Route::get('homepage', [HomepageSettingController::class, 'edit'])->name('homepage.edit');
            Route::put('homepage', [HomepageSettingController::class, 'update'])->name('homepage.update');

            Route::resource('trust-items', TrustItemController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::post('trust-items-reorder', [TrustItemController::class, 'reorder'])->name('trust-items.reorder');

            // Pricing page strategy/copy/currency config — platform-identity
            // tier, same as Homepage settings. The plans/categories/features
            // content itself lives in the manage-website group below.
            Route::put('pricing/settings', [PricingSettingController::class, 'update'])->name('pricing.settings.update');

            // Payment provider credentials (M11 §17) — the secret key
            // itself never leaves PaymentSettingController's response,
            // Super-Admin-only just like every other platform-identity
            // setting in this group.
            Route::get('commerce/payment-settings', [PaymentSettingController::class, 'edit'])->name('commerce.payment-settings.edit');
            Route::put('commerce/payment-settings', [PaymentSettingController::class, 'update'])->name('commerce.payment-settings.update');

            // Final-hardening milestone — Google sign-in and reCAPTCHA
            // configuration. Same manage-settings boundary and DB-backed
            // single-row pattern as every other credential above.
            Route::get('settings/google-auth', [GoogleAuthSettingController::class, 'edit'])->name('settings.google-auth.edit');
            Route::put('settings/google-auth', [GoogleAuthSettingController::class, 'update'])->name('settings.google-auth.update');

            Route::get('settings/recaptcha', [RecaptchaSettingController::class, 'edit'])->name('settings.recaptcha.edit');
            Route::put('settings/recaptcha', [RecaptchaSettingController::class, 'update'])->name('settings.recaptcha.update');

            // M14 — status page administration (services visibility,
            // incidents, docs/support config). Same manage-settings
            // boundary as every other platform-identity setting above.
            Route::prefix('status')->name('status.')->group(function () {
                Route::get('/', [StatusAdminController::class, 'index'])->name('index');
                Route::put('settings', [StatusAdminController::class, 'updateSettings'])->name('settings.update');
                Route::put('services/{service}', [StatusAdminController::class, 'updateService'])->name('services.update');

                Route::get('incidents', [StatusIncidentController::class, 'index'])->name('incidents.index');
                Route::post('incidents', [StatusIncidentController::class, 'store'])->name('incidents.store');
                Route::post('incidents/{incident}/updates', [StatusIncidentController::class, 'addUpdate'])->name('incidents.updates.store');
                Route::delete('incidents/{incident}', [StatusIncidentController::class, 'destroy'])->name('incidents.destroy');
            });

            // M14/M15 — platform readiness/activation, live system health,
            // and real license activation against KMD-Platform. Same
            // manage-settings boundary as everything else in this group;
            // no new permission introduced.
            Route::prefix('platform')->name('platform.')->group(function () {
                Route::get('/', [PlatformController::class, 'hub'])->name('index');
                Route::get('readiness', [PlatformController::class, 'index'])->name('readiness');
                Route::post('activate', [PlatformController::class, 'activate'])->name('activate');

                Route::get('health', [SystemHealthController::class, 'index'])->name('health');

                Route::get('license', [LicenseController::class, 'edit'])->name('license.edit');
                Route::post('license', [LicenseController::class, 'activate'])->name('license.activate');
                Route::post('license/refresh', [LicenseController::class, 'refresh'])->name('license.refresh');
                Route::delete('license', [LicenseController::class, 'destroy'])->name('license.destroy');

                // M18 §D — same manage-settings boundary as everything
                // else in this group, no new permission introduced.
                Route::post('update/check', [UpdateController::class, 'check'])->name('update.check');
                Route::post('update/install', [UpdateController::class, 'install'])->name('update.install');

                // Config-audit follow-up — previously env-only scheduler
                // intervals and upload limit, same manage-settings
                // boundary as everything else in this group.
                Route::put('operations', [LicenseController::class, 'updateOperations'])->name('operations.update');
            });
        });

    // Staff invitations — the counterpart to the client invite flow above,
    // gated on `manage-users` (Super-Admin-only), the permission that's
    // existed since RolePermissionSeeder but had no route using it yet.
    Route::middleware('permission:manage-users')
        ->prefix('admin/team')
        ->name('admin.team.')
        ->group(function () {
            Route::get('/', [TeamController::class, 'index'])->name('index');
            Route::get('{member}', [TeamController::class, 'show'])->name('show');
            Route::post('invite', [TeamController::class, 'invite'])->name('invite');
            Route::delete('invitations/{invitation}', [TeamController::class, 'revoke'])->name('invitations.revoke');
            Route::put('{member}/role', [TeamController::class, 'updateRole'])->name('role.update');
            Route::patch('{member}/active', [TeamController::class, 'toggleActive'])->name('active.toggle');
        });

    // The M12 Communications hub — email configuration, templates, and
    // delivery log. Super-Admin-only (`manage-communications`), the same
    // boundary as manage-settings/payment-settings above: platform
    // credentials and every customer's email address pass through here.
    Route::middleware('permission:manage-communications')
        ->prefix('admin/communications')
        ->name('admin.communications.')
        ->group(function () {
            Route::get('/', [CommunicationsController::class, 'index'])->name('index');

            Route::get('email/settings', [EmailSettingController::class, 'edit'])->name('email.settings.edit');
            Route::put('email/settings', [EmailSettingController::class, 'update'])->name('email.settings.update');
            Route::post('email/test', [EmailSettingController::class, 'test'])->name('email.test');

            Route::get('email/templates', [EmailTemplateController::class, 'index'])->name('email.templates.index');
            Route::put('email/templates/{email_template}', [EmailTemplateController::class, 'update'])->name('email.templates.update');

            Route::get('email/log', [EmailLogController::class, 'index'])->name('email.log.index');

            // Order confirmation, invoice and receipt: email and PDF previews built from sample data only.
            Route::get('documents', [DocumentPreviewController::class, 'index'])->name('documents.index');
            Route::get('documents/{type}/email', [DocumentPreviewController::class, 'email'])->name('documents.email');
            Route::get('documents/{type}/pdf', [DocumentPreviewController::class, 'pdf'])->name('documents.pdf');
            Route::post('documents/{type}/test', [DocumentPreviewController::class, 'test'])
                ->middleware('throttle:5,1,document-test')
                ->name('documents.test');

            // M18 follow-up §4 -- generic, configurable SMS provider.
            // Same permission boundary as email above.
            Route::get('sms/settings', [SmsSettingController::class, 'edit'])->name('sms.settings.edit');
            Route::put('sms/settings', [SmsSettingController::class, 'update'])->name('sms.settings.update');
            Route::post('sms/test', [SmsSettingController::class, 'test'])
                ->middleware('throttle:5,1,sms-test')
                ->name('sms.test');
        });

    // The Commerce hub (M11 §4/§24) — reachable by anyone who can manage
    // either products or orders, mirroring the Website Manager pattern;
    // individual cards inside it are filtered by the specific permission
    // each one actually needs.
    Route::middleware('permission:manage-products|manage-orders')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('commerce', [CommerceController::class, 'index'])->name('commerce.index');
        });

    // Product catalogue — a distinct business capability from website
    // content (M11 §23), never folded into `manage-website`.
    Route::middleware('permission:manage-products')
        ->prefix('admin/commerce')
        ->name('admin.commerce.')
        ->group(function () {
            Route::resource('products', ProductController::class)->except(['show']);
            Route::post('products-reorder', [ProductController::class, 'reorder'])->name('products.reorder');

            Route::resource('product-categories', ProductCategoryController::class)->only(['store', 'update', 'destroy']);
            Route::post('product-categories-reorder', [ProductCategoryController::class, 'reorder'])->name('product-categories.reorder');
        });

    // Orders — financial records, gated separately from product-catalogue
    // management so a role could (in principle) manage the catalogue
    // without touching orders, or vice versa (M11 §14/§23).
    Route::middleware('permission:manage-orders')
        ->prefix('admin/commerce')
        ->name('admin.commerce.')
        ->group(function () {
            Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
            // Declared ahead of `orders/{order}` so "export" is never
            // swallowed by the wildcard (M12 §3).
            Route::get('orders-export', [AdminOrderController::class, 'export'])->name('orders.export');
            Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
            Route::put('orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
        });

    // The M12 Analytics workspace — Super Admin + Admin, the same
    // boundary Admin already crosses via manage-orders/manage-products
    // (M12 §12); a deeper drill-down complement to the M10 Executive
    // Dashboard, not a replacement for it.
    Route::middleware('permission:view-analytics')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
            Route::get('analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');
        });

    // Pricing content — plans, categories, features. Business content an
    // Admin already maintains alongside Services/Projects/Testimonials
    // (M7 §21 judgment call, documented in the M7 report), not a
    // Super-Admin-only identity concern.
    Route::middleware('permission:manage-website')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('pricing', [PricingWorkspaceController::class, 'index'])->name('pricing.index');

            Route::resource('pricing-categories', PricingCategoryController::class)->only(['store', 'update', 'destroy']);
            Route::post('pricing-categories-reorder', [PricingCategoryController::class, 'reorder'])->name('pricing-categories.reorder');

            Route::resource('pricing-features', PricingFeatureController::class)->only(['store', 'update', 'destroy']);
            Route::post('pricing-features-reorder', [PricingFeatureController::class, 'reorder'])->name('pricing-features.reorder');

            Route::resource('pricing-plans', PricingPlanController::class)->only(['store', 'update', 'destroy']);
            Route::post('pricing-plans-reorder', [PricingPlanController::class, 'reorder'])->name('pricing-plans.reorder');

            Route::prefix('pricing-plans/{pricing_plan}')->name('pricing-plans.')->group(function () {
                Route::post('features', [PricingPlanFeatureController::class, 'store'])->name('features.store');
                Route::delete('features/{pricing_feature}', [PricingPlanFeatureController::class, 'destroy'])->name('features.destroy');
                Route::post('features-reorder', [PricingPlanFeatureController::class, 'reorder'])->name('features.reorder');
            });
        });

    // The M13 Blog hub — mirrors the Pricing/Website-CMS blocks above:
    // one entry point, Posts/Categories/Tags each their own page, all
    // gated on the same `manage-website` boundary Admin already crosses
    // for Services/Portfolio/Testimonials (M13 §26/§27).
    Route::middleware('permission:manage-website')
        ->prefix('admin/blog')
        ->name('admin.blog.')
        ->group(function () {
            Route::get('/', [BlogAdminController::class, 'index'])->name('index');

            Route::resource('posts', PostController::class)->except(['show']);
            Route::get('posts/{post}/preview', [PostController::class, 'preview'])->name('posts.preview');
            Route::resource('categories', PostCategoryController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['categories' => 'post_category']);
            Route::resource('tags', PostTagController::class)
                ->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['tags' => 'post_tag']);
        });

    // M17 — the Page CMS. Same `manage-website` boundary and same
    // resource+preview shape as admin/blog/posts above; deliberately its
    // own top-level prefix (not nested under admin/blog) since a Page is a
    // general-purpose site page, not blog content.
    Route::middleware('permission:manage-website')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::resource('pages', PageController::class)->except(['show']);
            Route::get('pages/{page}/preview', [PageController::class, 'preview'])->name('pages.preview');
        });

    // M17 — the Form Builder. Same `manage-website` boundary as Pages
    // above. Submissions are nested under their form (never a bare
    // /admin/submissions/{id} — a submission is meaningless without
    // knowing which form's field definitions decode its data).
    Route::middleware('permission:manage-website')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::resource('forms', FormController::class)->except(['show']);

            Route::prefix('forms/{form}/submissions')
                ->name('forms.submissions.')
                ->group(function () {
                    Route::get('/', [FormSubmissionController::class, 'index'])->name('index');
                    Route::get('{submission}', [FormSubmissionController::class, 'show'])->name('show');
                    Route::put('{submission}', [FormSubmissionController::class, 'updateStatus'])->name('status.update');
                    Route::delete('{submission}', [FormSubmissionController::class, 'destroy'])->name('destroy');
                    Route::post('{submission}/convert-to-project', [FormSubmissionController::class, 'convertToProject'])->name('convert-to-project');
                    Route::get('{submission}/files/{field}', [FormSubmissionController::class, 'downloadFile'])->name('files.download');
                    Route::get('{submission}/files/{field}/{row}/{subField}', [FormSubmissionController::class, 'downloadRepeaterFile'])->name('files.download-repeater');
                });
        });

    // Redirects (NexxBuild): permanent internal redirects, created by a slug change or by hand.
    Route::middleware('permission:manage-website')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::resource('redirects', RedirectController::class)->only(['index', 'store', 'update', 'destroy']);
        });

    // Website CMS — services/technologies/FAQs/testimonials/projects. Gated
    // on the `manage-website` permission at the route level (belt) as well
    // as in every controller action via policies (suspenders) — never trust
    // the frontend nav hiding a link as the only guard (M1 security posture).
    Route::middleware('permission:manage-website')
        ->prefix('admin/website')
        ->name('admin.')
        ->group(function () {
            Route::resource('services', ServiceController::class)->except(['show']);
            Route::post('services-reorder', [ServiceController::class, 'reorder'])->name('services.reorder');

            Route::resource('technologies', TechnologyController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('marquee-images', MarqueeImageController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('faqs', FaqController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('testimonials', TestimonialController::class)->only(['index', 'store', 'update', 'destroy']);

            Route::resource('project-categories', ProjectCategoryController::class)->only(['index', 'store', 'update', 'destroy']);

            // Explicit `website.` name prefix on this block only -- the
            // resource's default name (`admin.projects.*`) collided with
            // the unrelated `admin.projects.index` route above (the M10
            // operational Projects workspace, a completely different page
            // at `admin/projects`). Same URIs as before, since the prefix
            // is on the *name*, not the path; the two pages were always
            // reachable directly, but `route('admin.projects.index')`
            // silently resolved to whichever of the two got registered
            // last, and `php artisan route:cache` refused to run at all
            // because a cached route table can't tolerate a duplicate name.
            Route::name('website.')->group(function () {
                Route::resource('projects', ProjectController::class)->except(['show']);
                Route::post('projects-reorder', [ProjectController::class, 'reorder'])->name('projects.reorder');

                Route::prefix('projects/{project}')->name('projects.')->group(function () {
                    Route::post('media', [ProjectMediaController::class, 'store'])->name('media.store');
                    Route::delete('media/{medium}', [ProjectMediaController::class, 'destroy'])->name('media.destroy');
                    Route::post('media-reorder', [ProjectMediaController::class, 'reorder'])->name('media.reorder');

                    Route::post('sections', [ProjectSectionController::class, 'store'])->name('sections.store');
                    Route::put('sections/{section}', [ProjectSectionController::class, 'update'])->name('sections.update');
                    Route::delete('sections/{section}', [ProjectSectionController::class, 'destroy'])->name('sections.destroy');
                    Route::post('sections-reorder', [ProjectSectionController::class, 'reorder'])->name('sections.reorder');
                });
            });
        });
});
