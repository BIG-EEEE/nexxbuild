<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\User;

/**
 * "Settings" and "Analytics" aren't searchable *records* — they're single
 * configuration pages — so rather than fabricate a fake generic settings
 * model, this provider is a small static index of real destinations, each
 * gated by the exact permission its own route already requires. authorize()
 * is always true at the category level; every individual link is filtered
 * by its own permission inside search(), since different settings pages
 * require different abilities (manage-settings vs manage-communications).
 */
class QuickLinkSearchProvider implements PortalSearchProvider
{
    /**
     * @var array<int, array{label: string, keywords: array<int, string>, permission: string, url: string}>
     */
    private const LINKS = [
        [
            'label' => 'Site Settings',
            'keywords' => ['branding', 'seo', 'general settings', 'footer', 'contact defaults'],
            'permission' => 'manage-settings',
            'url' => '/portal/admin/settings',
        ],
        [
            'label' => 'Google Analytics',
            'keywords' => ['ga4', 'analytics', 'measurement id', 'google analytics'],
            'permission' => 'manage-settings',
            'url' => '/portal/admin/settings',
        ],
        [
            'label' => 'Google Sign-In',
            'keywords' => ['google oauth', 'google login', 'oauth', 'client id', 'client secret'],
            'permission' => 'manage-settings',
            'url' => '/portal/admin/settings/google-auth',
        ],
        [
            'label' => 'reCAPTCHA Settings',
            'keywords' => ['recaptcha', 'captcha', 'site key', 'secret key'],
            'permission' => 'manage-settings',
            'url' => '/portal/admin/settings/recaptcha',
        ],
        [
            'label' => 'Payment Settings',
            'keywords' => ['paystack', 'stripe', 'payment provider', 'gateway'],
            'permission' => 'manage-settings',
            'url' => '/portal/admin/commerce/payment-settings',
        ],
        [
            'label' => 'Homepage Settings',
            'keywords' => ['homepage', 'hero'],
            'permission' => 'manage-settings',
            'url' => '/portal/admin/homepage',
        ],
        [
            'label' => 'Status Page Admin',
            'keywords' => ['status page', 'incidents', 'uptime'],
            'permission' => 'manage-settings',
            'url' => '/portal/admin/status',
        ],
        [
            'label' => 'License',
            'keywords' => ['license', 'activation', 'domain'],
            'permission' => 'manage-settings',
            'url' => '/portal/admin/platform/license',
        ],
        [
            'label' => 'Software Updates',
            'keywords' => ['update', 'version', 'upgrade', 'changelog'],
            'permission' => 'manage-settings',
            'url' => '/portal/admin/platform/license',
        ],
        [
            'label' => 'System Health',
            'keywords' => ['health', 'scheduler', 'cron', 'diagnostics', 'queue', 'uptime'],
            'permission' => 'manage-settings',
            'url' => '/portal/admin/platform/health',
        ],
        [
            'label' => 'Email Settings',
            'keywords' => ['email', 'smtp', 'mail'],
            'permission' => 'manage-communications',
            'url' => '/portal/admin/communications/email/settings',
        ],
        [
            'label' => 'Email Templates',
            'keywords' => ['email template', 'template'],
            'permission' => 'manage-communications',
            'url' => '/portal/admin/communications/email/templates',
        ],
        [
            'label' => 'SMS Settings',
            'keywords' => ['sms', 'text message', 'provider'],
            'permission' => 'manage-communications',
            'url' => '/portal/admin/communications/sms/settings',
        ],
    ];

    public function category(): string
    {
        return 'Settings';
    }

    public function authorize(User $user): bool
    {
        return true;
    }

    public function search(User $user, string $term): array
    {
        $term = strtolower($term);

        return collect(self::LINKS)
            ->filter(fn (array $link) => $user->can($link['permission']))
            ->filter(fn (array $link) => str_contains(strtolower($link['label']), $term)
                || collect($link['keywords'])->contains(fn (string $k) => str_contains($k, $term)))
            ->map(fn (array $link) => [
                'title' => $link['label'],
                'subtitle' => null,
                'url' => $link['url'],
            ])
            ->values()
            ->all();
    }
}
