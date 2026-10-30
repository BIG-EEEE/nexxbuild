<?php

namespace Tests\Feature\Portal\Admin;

use App\Mail\DocumentMail;
use App\Models\EmailLog;
use App\Models\EmailSetting;
use App\Support\Brand;
use App\Support\Cms\Modules;
use App\Support\Documents\DocumentData;
use App\Support\Documents\DocumentEmail;
use App\Support\Documents\DocumentPdf;
use App\Support\Documents\DocumentType;
use App\Support\Documents\Money;
use App\Support\Documents\SampleDocuments;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Portal\PortalTestCase;

/** Order confirmation, invoice and receipt: totals, the email, the PDF, and the admin preview that shows them. */
class DocumentPreviewTest extends PortalTestCase
{
    public function test_totals_are_worked_out_in_minor_units(): void
    {
        $doc = new DocumentData(
            type: DocumentType::Invoice, number: 'INV-1', issuedOn: now(), currency: 'GHS', client: ['Name' => 'A'],
            lines: [['description' => 'One', 'quantity' => 3, 'unit' => 1999], ['description' => 'Two', 'quantity' => 1, 'unit' => 501]],
            discount: 500, taxRate: 15.0, taxLabel: 'VAT',
        );

        $this->assertSame(6498, $doc->subtotal());
        $this->assertSame(900, $doc->tax()); // 15% of 5998 = 899.7, rounded
        $this->assertSame(5998 + 900, $doc->total());
        $this->assertSame($doc->total(), $doc->balanceDue());
        $this->assertSame('GH₵1,234.50', Money::format(123450, 'GHS'));
        $this->assertSame('XOF 5.00', Money::format(500, 'xof'));
    }

    public function test_a_receipt_has_nothing_left_to_pay(): void
    {
        $doc = SampleDocuments::make(DocumentType::Receipt);

        $this->assertGreaterThan(0, $doc->total());
        $this->assertSame(0, $doc->balanceDue());
    }

    public function test_every_document_renders_as_a_pdf_in_both_looks(): void
    {
        foreach (DocumentType::cases() as $type) {
            foreach (Brand::STYLES as $style) {
                $bytes = (new DocumentPdf)->output(SampleDocuments::make($type), $style);
                $this->assertStringStartsWith('%PDF', $bytes, "{$type->value}/{$style}");
                $this->assertGreaterThan(2000, strlen($bytes));
            }
        }
    }

    public function test_the_email_carries_the_number_the_items_and_says_sample(): void
    {
        foreach (DocumentType::cases() as $type) {
            foreach (Brand::STYLES as $style) {
                $doc = SampleDocuments::make($type);
                $mail = DocumentEmail::build($doc, $style);

                $html = $mail->html();
                $this->assertStringContainsString($doc->number, $html);
                $this->assertStringContainsString('Website design and build', $html);
                $this->assertStringContainsString('[Sample]', $mail->subject());
                $this->assertStringContainsString('placeholder', $html);

                $text = $mail->text();
                $this->assertStringContainsString($doc->number, $text);
                $this->assertStringNotContainsString('<', $text);
            }
        }
    }

    public function test_email_text_is_escaped_and_links_must_be_http(): void
    {
        $html = \App\Mail\BrandedMail::make('Hi')->style('modern')
            ->line('<script>alert(1)</script>')
            ->action('Click', 'javascript:alert(1)')
            ->html();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_guests_and_other_roles_cannot_open_the_documents_page(): void
    {
        $this->get('/portal/admin/communications/documents')->assertRedirect('/login');
        $this->actingAs($this->admin())->get('/portal/admin/communications/documents')->assertForbidden();
        $this->actingAs($this->admin())->get('/portal/admin/communications/documents/invoice/pdf')->assertForbidden();
    }

    public function test_a_super_admin_sees_all_three_documents_and_can_open_each_preview(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->get('/portal/admin/communications/documents')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Portal/Admin/Communications/Documents')
                ->has('documents', 3)
                ->where('documents.0.slug', 'order-confirmation')
                ->where('sendTo', $admin->email));

        foreach (DocumentType::cases() as $type) {
            $this->actingAs($admin)->get("/portal/admin/communications/documents/{$type->value}/email?style=classic")
                ->assertOk()
                ->assertHeader('X-Robots-Tag', 'noindex')
                ->assertSee($type->datePrefix(), false);

            $pdf = $this->actingAs($admin)->get("/portal/admin/communications/documents/{$type->value}/pdf");
            $pdf->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('Content-Type'));
        }

        $this->actingAs($admin)->get('/portal/admin/communications/documents/not-a-document/pdf')->assertNotFound();
    }

    public function test_sending_a_sample_is_refused_honestly_while_email_is_off(): void
    {
        Mail::fake();

        $this->actingAs($this->superAdmin())
            ->post('/portal/admin/communications/documents/invoice/test')
            ->assertRedirect()
            ->assertSessionHas('error');

        Mail::assertNothingSent();
    }

    public function test_a_sample_goes_to_the_signed_in_user_only_with_its_pdf_and_is_logged(): void
    {
        Mail::fake();
        EmailSetting::current()->update(['host' => 'smtp.example.org', 'from_address' => 'enquiries@example.org', 'enabled' => true]);
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->post('/portal/admin/communications/documents/receipt/test?style=classic')
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(DocumentMail::class, function (DocumentMail $mail) use ($admin) {
            return $mail->hasTo($admin->email)
                && $mail->doc->type === DocumentType::Receipt
                && $mail->style === 'classic'
                && count($mail->attachments()) === 1;
        });
        $this->assertSame(1, EmailLog::query()->where('template_key', 'document_receipt_sample')->where('status', 'sent')->count());
    }

    public function test_the_documents_pages_are_part_of_the_headless_admin(): void
    {
        $this->assertTrue(Modules::allows('portal/admin/communications/documents'));
        $this->assertTrue(Modules::allows('portal/admin/communications/documents/invoice/pdf'));
        $this->assertFalse(Modules::allows('portal/admin/communications/documents/../platform'));
    }
}
