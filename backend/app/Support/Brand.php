<?php

namespace App\Support;

use App\Models\SiteSetting;

/**
 * The company facts and colours every outgoing email and PDF uses, read from the one site settings row so a change in
 * Settings reaches the documents too. Colours are the NexxBuild palette (docs/ARCHITECTURE.md section 5).
 */
final class Brand
{
    public const STYLES = ['modern', 'classic'];

    public const LOGO_PATH = 'images/brand/nexxbuild-logo-email.png';

    /** The look used when nothing asks for a specific one. */
    public static function style(): string
    {
        $style = config('documents.style');

        return in_array($style, self::STYLES, true) ? $style : 'modern';
    }

    /** @return array{ink: string, muted: string, hair: string, teal: string, lime: string, canvas: string} */
    public static function palette(): array
    {
        return [
            'ink' => '#111a18',
            'muted' => '#59665f',
            'hair' => '#dce3d6',
            'teal' => '#075e54',
            'lime' => '#d5f36b',
            'canvas' => '#f7f8f2',
        ];
    }

    /** @return array<string, string|null> */
    public static function company(): array
    {
        $s = SiteSetting::current();
        $site = rtrim((string) config('frontend.site_url', 'https://nexxbuild.org'), '/');
        $name = filled($s->brand_name) ? (string) $s->brand_name : 'NexxBuild';

        return [
            'name' => $name,
            'legal_name' => $name,
            'website' => $site,
            'host' => (string) (parse_url($site, PHP_URL_HOST) ?: $site),
            'email' => $s->contact_email ?: config('mail.from.address'),
            'phone' => $s->contact_phone ?: null,
            'address' => $s->contact_location ?: null,
            'logo_url' => url(self::LOGO_PATH),
            'copyright' => '© '.now()->year.' '.$name,
        ];
    }

    /** The logo as an inline data URI, for PDFs (dompdf never fetches remote pictures). */
    public static function logoDataUri(): ?string
    {
        $file = public_path(self::LOGO_PATH);

        return is_file($file) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($file)) : null;
    }
}
