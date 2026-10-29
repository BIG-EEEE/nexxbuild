/**
 * Mirrors App\Support\Forms\FormFieldTypes / FormFieldSanitizer's output
 * shape (M17) — the closed field-type vocabulary the Form Builder editor
 * and the public form renderer both consume.
 */
export type FormFieldType =
    | 'text'
    | 'email'
    | 'phone'
    | 'number'
    | 'password'
    | 'textarea'
    | 'select'
    | 'multiselect'
    | 'radio'
    | 'checkbox'
    | 'checkbox_group'
    | 'date'
    | 'time'
    | 'datetime'
    | 'file'
    | 'multi_file'
    | 'hidden'
    | 'url'
    | 'rating'
    | 'consent'
    | 'repeater';

/** Sub-field types a repeater row may contain — mirrors
 *  App\Support\Forms\FormFieldTypes::REPEATER_SUB_TYPES. No nested
 *  repeaters, and no hidden/consent (meaningless inside a row). */
export type RepeaterSubFieldType =
    | 'text'
    | 'email'
    | 'phone'
    | 'number'
    | 'textarea'
    | 'select'
    | 'multiselect'
    | 'radio'
    | 'checkbox'
    | 'checkbox_group'
    | 'date'
    | 'url'
    | 'rating'
    | 'file'
    | 'multi_file';

export type ConditionalOperator =
    'equals' | 'not_equals' | 'contains' | 'selected' | 'greater_than' | 'less_than';

export interface FormFieldOption {
    label: string;
    value: string;
}

/** One column of a repeater's row schema — the shape `options` holds
 *  when `type === 'repeater'`, mirroring FormFieldSanitizer::sanitizeSubFields(). */
export interface RepeaterSubFieldDef {
    name: string;
    label: string;
    type: RepeaterSubFieldType;
    required: boolean;
}

export interface FormFieldValidation {
    required: boolean;
    min: number | null;
    max: number | null;
    file_types: string[] | null;
    max_file_size_kb: number | null;
}

export interface ConditionalLogic {
    field: string;
    operator: ConditionalOperator;
    value: string;
}

export interface FormFieldDef {
    id?: number;
    form_step_id?: number | null;
    type: FormFieldType;
    name: string;
    label: string;
    placeholder: string | null;
    help_text: string | null;
    options: FormFieldOption[] | RepeaterSubFieldDef[] | null;
    validation: FormFieldValidation;
    conditional_logic: ConditionalLogic | null;
    width: 'full' | 'half';
    order?: number;
    step_index?: number | null;
}

export interface FormStepDef {
    id?: number;
    title: string;
    description: string | null;
}

/** The full admin-editable form, as returned by FormController::edit(). */
export interface AdminForm {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    is_multistep: boolean;
    status: 'draft' | 'active';
    success_message: string | null;
    redirect_url: string | null;
    notify_admin: boolean;
    admin_recipient_emails: string | null;
    send_confirmation: boolean;
    confirmation_subject: string | null;
    confirmation_message: string | null;
    recaptcha_enabled: boolean;
    steps: FormStepDef[];
    fields: FormFieldDef[];
}

/** The read-only shape BlockHydrator resolves a `form` block's data into
 *  for public rendering — never the admin-editable AdminForm shape. */
export interface HydratedForm {
    id: number;
    slug: string;
    name: string;
    description: string | null;
    is_multistep: boolean;
    success_message: string | null;
    steps: { id: number; title: string; description: string | null }[];
    fields: FormFieldDef[];
    recaptcha: { enabled: boolean; siteKey: string | null; mode: 'v2' | 'v3' };
}
