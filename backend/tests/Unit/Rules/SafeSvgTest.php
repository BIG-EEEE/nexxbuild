<?php

namespace Tests\Unit\Rules;

use App\Rules\SafeSvg;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class SafeSvgTest extends TestCase
{
    private function fails(string $svgContents): bool
    {
        $file = UploadedFile::fake()->createWithContent('icon.svg', $svgContents);

        return Validator::make(['file' => $file], ['file' => [new SafeSvg]])->fails();
    }

    public function test_a_plain_icon_svg_passes(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M4 4h16v16H4z"/></svg>';

        $this->assertFalse($this->fails($svg));
    }

    /**
     * <style> and <use> are extremely common in real-world SVG exports
     * (Figma/Illustrator class-based fills, internal icon-sprite refs) —
     * the rule must not reject them outright, only when they actually
     * carry dangerous content.
     */
    public function test_a_svg_with_a_style_block_and_internal_use_reference_passes(): void
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><defs><style>.a{fill:#f00}</style>'
            .'<path id="icon-check" d="M1 1h2v2H1z"/></defs><use href="#icon-check"/></svg>';

        $this->assertFalse($this->fails($svg));
    }

    public function test_a_svg_with_an_inline_script_tag_fails(): void
    {
        $this->assertTrue($this->fails('<svg><script>alert(document.cookie)</script></svg>'));
    }

    public function test_a_svg_with_an_event_handler_attribute_fails(): void
    {
        $this->assertTrue($this->fails('<svg onload="alert(1)"></svg>'));
    }

    public function test_a_svg_with_a_literal_javascript_uri_fails(): void
    {
        $this->assertTrue($this->fails('<svg><a href="javascript:alert(1)"><rect/></a></svg>'));
    }

    /**
     * Regression guard for a real gap: a naive literal substring match on
     * "javascript:" is defeated by a tab spliced into the middle of the
     * word, which some browsers still parse as a valid URI scheme.
     */
    public function test_a_whitespace_obfuscated_javascript_uri_fails(): void
    {
        $this->assertTrue($this->fails("<svg><a href=\"java\tscript:alert(1)\"><rect/></a></svg>"));
    }

    /**
     * Regression guard: HTML-entity-encoded characters inside the URI
     * decode to "javascript:" in the browser even though the raw bytes
     * never contain that literal substring.
     */
    public function test_an_entity_encoded_javascript_uri_fails(): void
    {
        $this->assertTrue($this->fails('<svg><a href="&#106;avascript:alert(1)"><rect/></a></svg>'));
    }

    public function test_a_svg_with_a_smil_animate_element_fails(): void
    {
        $this->assertTrue($this->fails(
            '<svg><animate attributeName="href" from="#" to="javascript:alert(1)" begin="0s"/></svg>'
        ));
    }

    public function test_a_svg_with_an_iframe_fails(): void
    {
        $this->assertTrue($this->fails('<svg><iframe src="https://evil.example"></iframe></svg>'));
    }

    public function test_a_svg_with_a_css_import_fails(): void
    {
        $this->assertTrue($this->fails('<svg><style>@import url(https://evil.example/x.css);</style></svg>'));
    }

    public function test_a_non_svg_file_is_never_checked(): void
    {
        $file = UploadedFile::fake()->createWithContent('photo.jpg', str_repeat('x', 100));

        $this->assertFalse(Validator::make(['file' => $file], ['file' => [new SafeSvg]])->fails());
    }
}
