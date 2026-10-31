<?php

namespace App\Services\Communications;

/**
 * Replaces `{{token}}` placeholders with plain string substitution only
 * (M12 §7) — never Blade compilation, never `eval`, never anything that
 * could execute admin-typed content as code. A token not present in the
 * given `$values` map is left untouched in the output rather than
 * silently deleted, so a typo is visible instead of hidden.
 */
class TemplateRenderer
{
    /**
     * @param  array<string, string>  $values
     */
    public static function render(string $text, array $values): string
    {
        $replacements = [];

        foreach ($values as $token => $value) {
            $replacements['{{'.$token.'}}'] = $value;
        }

        return strtr($text, $replacements);
    }
}
