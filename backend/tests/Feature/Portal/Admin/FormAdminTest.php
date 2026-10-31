<?php

namespace Tests\Feature\Portal\Admin;

use App\Models\Form;
use Tests\Feature\Portal\PortalTestCase;

class FormAdminTest extends PortalTestCase
{
    public function test_a_guest_is_redirected_to_login(): void
    {
        $this->get('/portal/admin/forms')->assertRedirect('/login');
    }

    public function test_a_developer_cannot_view_forms(): void
    {
        $this->actingAs($this->developer())->get('/portal/admin/forms')->assertForbidden();
    }

    public function test_a_client_cannot_view_forms(): void
    {
        $this->actingAs($this->clientUser())->get('/portal/admin/forms')->assertForbidden();
    }

    public function test_an_admin_can_view_forms(): void
    {
        $this->actingAs($this->admin())->get('/portal/admin/forms')->assertOk();
    }

    public function test_a_super_admin_can_create_a_single_step_form(): void
    {
        $response = $this->actingAs($this->superAdmin())->post('/portal/admin/forms', [
            'name' => 'Contact Form',
            'slug' => 'contact-form',
            'is_multistep' => false,
            'status' => 'active',
            'notify_admin' => true,
            'send_confirmation' => false,
            'recaptcha_enabled' => false,
            'steps' => [],
            'fields' => [
                [
                    'type' => 'text', 'name' => 'full_name', 'label' => 'Full name',
                    'validation' => ['required' => true], 'width' => 'full',
                ],
                [
                    'type' => 'email', 'name' => 'email', 'label' => 'Email',
                    'validation' => ['required' => true], 'width' => 'full',
                ],
            ],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('forms', ['slug' => 'contact-form', 'status' => 'active']);
        $form = Form::where('slug', 'contact-form')->firstOrFail();
        $this->assertCount(2, $form->fields);
    }

    public function test_a_multistep_form_creates_steps_and_assigns_fields_to_them(): void
    {
        $this->actingAs($this->superAdmin())->post('/portal/admin/forms', [
            'name' => 'Job Application',
            'slug' => 'job-application',
            'is_multistep' => true,
            'status' => 'active',
            'notify_admin' => true,
            'send_confirmation' => false,
            'recaptcha_enabled' => false,
            'steps' => [
                ['title' => 'Personal Details', 'description' => null],
                ['title' => 'Documents', 'description' => null],
            ],
            'fields' => [
                ['type' => 'text', 'name' => 'name', 'label' => 'Name', 'validation' => ['required' => true], 'width' => 'full', 'step_index' => 0],
                ['type' => 'file', 'name' => 'cv', 'label' => 'CV', 'validation' => ['required' => true], 'width' => 'full', 'step_index' => 1],
            ],
        ]);

        $form = Form::where('slug', 'job-application')->firstOrFail();
        $this->assertCount(2, $form->steps);
        $this->assertCount(2, $form->fields);
        $this->assertNotNull($form->fields->firstWhere('name', 'name')->form_step_id);
        $this->assertSame($form->steps[0]->id, $form->fields->firstWhere('name', 'name')->form_step_id);
        $this->assertSame($form->steps[1]->id, $form->fields->firstWhere('name', 'cv')->form_step_id);
    }

    public function test_fields_without_a_name_or_label_are_dropped(): void
    {
        $this->actingAs($this->superAdmin())->post('/portal/admin/forms', [
            'name' => 'Bad Fields Form', 'slug' => 'bad-fields-form', 'is_multistep' => false, 'status' => 'draft',
            'notify_admin' => false, 'send_confirmation' => false, 'recaptcha_enabled' => false,
            'steps' => [],
            'fields' => [
                ['type' => 'text', 'name' => '', 'label' => 'No name', 'validation' => [], 'width' => 'full'],
                ['type' => 'text', 'name' => 'no_label', 'label' => '', 'validation' => [], 'width' => 'full'],
                ['type' => 'text', 'name' => 'valid_field', 'label' => 'Valid', 'validation' => [], 'width' => 'full'],
            ],
        ]);

        $form = Form::where('slug', 'bad-fields-form')->firstOrFail();
        $this->assertCount(1, $form->fields);
        $this->assertSame('valid_field', $form->fields->first()->name);
    }

    public function test_duplicate_field_names_within_a_form_are_deduplicated(): void
    {
        $this->actingAs($this->superAdmin())->post('/portal/admin/forms', [
            'name' => 'Dupe Form', 'slug' => 'dupe-form', 'is_multistep' => false, 'status' => 'draft',
            'notify_admin' => false, 'send_confirmation' => false, 'recaptcha_enabled' => false,
            'steps' => [],
            'fields' => [
                ['type' => 'text', 'name' => 'email', 'label' => 'Email 1', 'validation' => [], 'width' => 'full'],
                ['type' => 'text', 'name' => 'email', 'label' => 'Email 2', 'validation' => [], 'width' => 'full'],
            ],
        ]);

        $form = Form::where('slug', 'dupe-form')->firstOrFail();
        $this->assertCount(1, $form->fields);
        $this->assertSame('Email 1', $form->fields->first()->label);
    }

    public function test_conditional_logic_referencing_an_unknown_field_is_stripped(): void
    {
        $this->actingAs($this->superAdmin())->post('/portal/admin/forms', [
            'name' => 'Conditional Form', 'slug' => 'conditional-form', 'is_multistep' => false, 'status' => 'draft',
            'notify_admin' => false, 'send_confirmation' => false, 'recaptcha_enabled' => false,
            'steps' => [],
            'fields' => [
                [
                    'type' => 'text', 'name' => 'employer', 'label' => 'Employer', 'validation' => [], 'width' => 'full',
                    'conditional_logic' => ['field' => 'ghost_field', 'operator' => 'equals', 'value' => 'yes'],
                ],
            ],
        ]);

        $form = Form::where('slug', 'conditional-form')->firstOrFail();
        $this->assertNull($form->fields->first()->conditional_logic);
    }

    public function test_a_malformed_icon_or_unknown_field_type_is_dropped(): void
    {
        $response = $this->actingAs($this->superAdmin())->post('/portal/admin/forms', [
            'name' => 'Unknown Type Form', 'slug' => 'unknown-type-form', 'is_multistep' => false, 'status' => 'draft',
            'notify_admin' => false, 'send_confirmation' => false, 'recaptcha_enabled' => false,
            'steps' => [],
            'fields' => [
                ['type' => 'not_a_real_type', 'name' => 'x', 'label' => 'X', 'validation' => [], 'width' => 'full'],
                ['type' => 'text', 'name' => 'y', 'label' => 'Y', 'validation' => [], 'width' => 'full'],
            ],
        ]);

        $response->assertRedirect();
        $form = Form::where('slug', 'unknown-type-form')->firstOrFail();
        $this->assertCount(1, $form->fields);
        $this->assertSame('y', $form->fields->first()->name);
    }

    public function test_duplicate_slugs_are_rejected(): void
    {
        Form::factory()->create(['slug' => 'existing-form-slug']);

        $response = $this->actingAs($this->superAdmin())->post('/portal/admin/forms', [
            'name' => 'Another Form', 'slug' => 'existing-form-slug', 'is_multistep' => false, 'status' => 'draft',
            'notify_admin' => false, 'send_confirmation' => false, 'recaptcha_enabled' => false,
            'steps' => [], 'fields' => [],
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_an_admin_can_delete_a_form(): void
    {
        $form = Form::factory()->create();

        $this->actingAs($this->admin())->delete("/portal/admin/forms/{$form->slug}")->assertRedirect();

        $this->assertDatabaseMissing('forms', ['id' => $form->id]);
    }

    public function test_a_developer_cannot_delete_a_form(): void
    {
        $form = Form::factory()->create();

        $this->actingAs($this->developer())->delete("/portal/admin/forms/{$form->slug}")->assertForbidden();

        $this->assertDatabaseHas('forms', ['id' => $form->id]);
    }

    public function test_updating_a_form_replaces_its_fields_wholesale(): void
    {
        $form = Form::factory()->create();
        $form->fields()->create([
            'type' => 'text', 'name' => 'old_field', 'label' => 'Old', 'width' => 'full',
            'validation' => ['required' => false, 'min' => null, 'max' => null, 'file_types' => null, 'max_file_size_kb' => null],
        ]);

        $this->actingAs($this->superAdmin())->put("/portal/admin/forms/{$form->slug}", [
            'name' => $form->name, 'slug' => $form->slug, 'is_multistep' => false, 'status' => 'active',
            'notify_admin' => false, 'send_confirmation' => false, 'recaptcha_enabled' => false,
            'steps' => [],
            'fields' => [
                ['type' => 'text', 'name' => 'new_field', 'label' => 'New', 'validation' => [], 'width' => 'full'],
            ],
        ]);

        $form->refresh();
        $this->assertCount(1, $form->fields);
        $this->assertSame('new_field', $form->fields->first()->name);
    }
}
