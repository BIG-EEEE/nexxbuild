<?php

namespace App\Http\Requests\Admin;

use App\Models\SiteSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSiteSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', SiteSetting::current());
    }

    public function rules(): array
    {
        return [
            'brand_name' => ['required', 'string', 'max:120'],
            'short_name' => ['required', 'string', 'max:20'],
            'logo_path' => ['nullable', 'string', 'max:255'],
            'dark_logo_path' => ['nullable', 'string', 'max:255'],
            'mark_path' => ['nullable', 'string', 'max:255'],
            'dark_mark_path' => ['nullable', 'string', 'max:255'],
            'favicon_path' => ['nullable', 'string', 'max:255'],
            'accent_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'default_theme' => ['required', Rule::in(['dark', 'light'])],
            'allow_theme_toggle' => ['boolean'],

            'footer_text' => ['nullable', 'string', 'max:400'],
            'footer_copyright' => ['nullable', 'string', 'max:150'],

            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'contact_whatsapp' => ['nullable', 'string', 'max:40'],
            'contact_location' => ['nullable', 'string', 'max:120'],
            'contact_availability_text' => ['nullable', 'string', 'max:120'],

            'seo_default_title' => ['nullable', 'string', 'max:70'],
            'seo_default_description' => ['nullable', 'string', 'max:160'],
            'seo_default_og_image' => ['nullable', 'string', 'max:255'],
            'seo_robots_default' => ['required', 'string', 'max:60'],

            // M14 — Coming Soon / maintenance mode.
            'coming_soon_enabled' => ['boolean'],
            'coming_soon_headline' => ['nullable', 'string', 'max:120'],
            'coming_soon_message' => ['nullable', 'string', 'max:500'],
            'coming_soon_launch_at' => ['nullable', 'date'],
            'coming_soon_cta_label' => ['nullable', 'string', 'max:60'],
            'coming_soon_cta_url' => ['nullable', 'string', 'max:255'],

            // Google Analytics 4 — not a secret, see SiteSetting's own
            // comment on why this lives here rather than an encrypted
            // settings table.
            'ga4_enabled' => ['boolean'],
            'ga4_measurement_id' => ['nullable', 'string', 'regex:/^G-[A-Z0-9]+$/', 'max:20'],
        ];
    }
}
