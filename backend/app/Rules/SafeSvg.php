<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Browsers don't execute scripts inside SVGs loaded via <img src> (every
 * consumer in this app), but this app also lets admins open a media file's
 * URL directly — so a blocklist check on upload is worthwhile defense in
 * depth, not full sanitization. Only runs against SVG uploads.
 *
 * The blocklist covers both literal dangerous markup and the common
 * obfuscation tricks that defeat a naive substring match: whitespace/
 * control characters spliced into "javascript:" (some browsers tolerate
 * this in URI contexts) and HTML-entity-encoded characters, both decoded/
 * normalized before matching rather than matched literally.
 */
class SafeSvg implements ValidationRule
{
    private const DANGEROUS_PATTERNS = [
        '/<script/i',
        '/on\w+\s*=/i',
        '/javascript\s*:/i',
        '/<foreignobject/i',
        '/<iframe/i',
        '/<embed/i',
        '/<object/i',
        // SMIL animation elements can set an attribute like xlink:href to a
        // javascript: URI over time — genuinely dangerous and essentially
        // never present in a plain icon/logo SVG, unlike <style>/<use>
        // (both extremely common in real exports and blocked separately
        // only when they actually contain javascript:/@import below).
        '/<set[\s>]/i',
        '/<animate/i',
        '/data\s*:\s*text\/html/i',
        '/@import/i',
        '/expression\s*\(/i',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || $value->getMimeType() !== 'image/svg+xml') {
            return;
        }

        $contents = file_get_contents($value->getRealPath());

        if ($contents === false) {
            $fail('The :attribute could not be read.');

            return;
        }

        // Decode entities and strip characters that some browsers ignore
        // inside a URI (tabs/newlines/NUL) before matching — otherwise
        // "java\tscript:" or "&#106;avascript:" slips past a literal
        // substring check while still executing in the browser.
        $normalized = html_entity_decode($contents, ENT_QUOTES | ENT_HTML5);
        $normalized = preg_replace('/[\x00\t\n\r]/', '', $normalized) ?? $normalized;

        foreach ([$contents, $normalized] as $candidate) {
            foreach (self::DANGEROUS_PATTERNS as $pattern) {
                if (preg_match($pattern, $candidate) === 1) {
                    $fail('The :attribute contains disallowed SVG content.');

                    return;
                }
            }
        }
    }
}
