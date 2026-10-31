<?php

namespace App\Support\Forms;

use App\Models\Form;
use App\Models\RecaptchaSetting;

/**
 * Turns a `Form` (+ its steps/fields) into the plain array shape
 * `PublicForm.tsx` expects. Shared by the Page block renderer
 * (App\Support\Blog\BlockHydrator) and any controller that gives a Form
 * its own dedicated public route (e.g. StartProjectController) — one
 * hydration shape, never duplicated.
 */
class FormHydrator
{
    /**
     * @return array<string, mixed>|null null if the form doesn't exist or isn't active
     */
    public static function hydrate(Form|int|null $form): ?array
    {
        $form = $form instanceof Form
            ? $form
            : ($form === null ? null : Form::query()->active()->with(['steps', 'fields'])->find($form));

        if (! $form || $form->status !== 'active') {
            return null;
        }

        $form->loadMissing(['steps', 'fields']);

        $recaptcha = $form->recaptcha_enabled ? RecaptchaSetting::current() : null;

        return [
            'id' => $form->id,
            'slug' => $form->slug,
            'name' => $form->name,
            'description' => $form->description,
            'is_multistep' => $form->is_multistep,
            'success_message' => $form->success_message,
            'steps' => $form->steps->map(fn ($s) => [
                'id' => $s->id, 'title' => $s->title, 'description' => $s->description,
            ])->values(),
            'fields' => $form->fields->map(fn ($f) => [
                'id' => $f->id, 'form_step_id' => $f->form_step_id, 'type' => $f->type, 'name' => $f->name,
                'label' => $f->label, 'placeholder' => $f->placeholder, 'help_text' => $f->help_text,
                'options' => $f->options, 'validation' => $f->validation, 'conditional_logic' => $f->conditional_logic,
                'width' => $f->width,
            ])->values(),
            'recaptcha' => $recaptcha && $recaptcha->isConfigured() ? [
                'enabled' => true, 'siteKey' => $recaptcha->site_key, 'mode' => $recaptcha->mode,
            ] : ['enabled' => false, 'siteKey' => null, 'mode' => 'v3'],
        ];
    }
}
