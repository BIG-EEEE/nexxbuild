<?php

namespace Database\Seeders;

use App\Models\Form;
use Illuminate\Database\Seeder;

/**
 * Seeds the one "Contact" Form through the same Eloquent models the admin
 * Form Builder UI writes to — no bespoke table (same convention as
 * StartProjectFormSeeder). Field set matches the frontend's existing
 * ContactFormPreview component (frontend/src/components/sections/
 * contact-form-preview.tsx) exactly, so re-enabling the submit button
 * there needs no field changes on either side.
 *
 * `project_type` is a plain text field, not `select`: the frontend's
 * options come from the live services list (CMS-driven, changes over
 * time), and FormSubmissionValidator enforces `Rule::in()` against a
 * select field's own options — a static mirror of a dynamic list would
 * eventually reject valid submissions.
 */
class ContactFormSeeder extends Seeder
{
    public function run(): void
    {
        $form = Form::updateOrCreate(
            ['slug' => 'contact'],
            [
                'name' => 'Contact',
                'description' => 'The /contact page enquiry form.',
                'is_multistep' => false,
                'status' => 'active',
                'success_message' => "Thanks — we've received your message and will be in touch shortly.",
                'notify_admin' => true,
                'send_confirmation' => true,
                'confirmation_subject' => "We've received your message",
                'confirmation_message' => 'Thanks for reaching out. A real person on our team will read this and reply directly — no bots, no mailing list.',
                'recaptcha_enabled' => false,
            ]
        );

        $form->fields()->delete();
        $form->steps()->delete();

        $order = 0;
        $create = function (array $field) use ($form, &$order) {
            $form->fields()->create([...$field, 'form_step_id' => null, 'order' => $order++]);
        };

        $create(['type' => 'text', 'name' => 'name', 'label' => 'Name', 'validation' => $this->validation(required: true), 'width' => 'half']);
        $create(['type' => 'email', 'name' => 'email', 'label' => 'Work email', 'validation' => $this->validation(required: true), 'width' => 'half']);
        $create(['type' => 'text', 'name' => 'company', 'label' => 'Company', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['type' => 'text', 'name' => 'projectType', 'label' => 'What do you need?', 'validation' => $this->validation(), 'width' => 'half']);
        $create([
            'type' => 'select', 'name' => 'timeline', 'label' => 'Timeline',
            'options' => $this->opts(['As soon as possible', 'Within three months', 'Within six months', 'No fixed date', 'Just exploring']),
            'validation' => $this->validation(), 'width' => 'half',
        ]);
        $create(['type' => 'text', 'name' => 'budget', 'label' => 'Budget', 'validation' => $this->validation(), 'width' => 'half']);
        $create(['type' => 'textarea', 'name' => 'description', 'label' => 'About your project', 'validation' => $this->validation(required: true, min: 20)]);
        $create(['type' => 'url', 'name' => 'link', 'label' => 'A link to an example or your current site', 'validation' => $this->validation()]);
        $create([
            'type' => 'multi_file', 'name' => 'attachments', 'label' => 'Attachments',
            'validation' => $this->fileValidation(['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx']),
        ]);
    }

    /** @return array{label: string, value: string}[] */
    private function opts(array $labels): array
    {
        return collect($labels)->map(fn ($l) => ['label' => $l, 'value' => $l])->all();
    }

    private function validation(bool $required = false, ?int $min = null): array
    {
        return ['required' => $required, 'min' => $min, 'max' => null, 'file_types' => null, 'max_file_size_kb' => null];
    }

    private function fileValidation(array $types, bool $required = false): array
    {
        return ['required' => $required, 'min' => null, 'max' => null, 'file_types' => $types, 'max_file_size_kb' => 10240];
    }
}
