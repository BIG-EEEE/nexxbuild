import {
    AlignLeft,
    Calendar,
    CalendarClock,
    Check,
    CheckSquare,
    ChevronDownSquare,
    Circle,
    Clock,
    EyeOff,
    File,
    Files,
    Hash,
    KeySquare,
    Link2,
    List,
    Mail,
    Phone,
    Rows3,
    Star,
    Type,
    type LucideIcon,
} from 'lucide-react';
import { type FormFieldDef, type FormFieldType } from '@/types/forms';

export interface FormFieldCatalogEntry {
    type: FormFieldType;
    label: string;
    icon: LucideIcon;
    group: 'BASIC' | 'CHOICE' | 'DATE/TIME' | 'FILES' | 'REPEATER' | 'ADVANCED';
    needsOptions: boolean;
    defaultData: () => Omit<FormFieldDef, 'name'>;
}

function base(label: string): Omit<FormFieldDef, 'name' | 'type'> {
    return {
        label,
        placeholder: null,
        help_text: null,
        options: null,
        validation: { required: false, min: null, max: null, file_types: null, max_file_size_kb: null },
        conditional_logic: null,
        width: 'full',
    };
}

export const FORM_FIELD_CATALOG: FormFieldCatalogEntry[] = [
    {
        type: 'text',
        label: 'Text',
        icon: Type,
        group: 'BASIC',
        needsOptions: false,
        defaultData: () => ({ type: 'text', ...base('Text') }),
    },
    {
        type: 'email',
        label: 'Email',
        icon: Mail,
        group: 'BASIC',
        needsOptions: false,
        defaultData: () => ({ type: 'email', ...base('Email') }),
    },
    {
        type: 'phone',
        label: 'Phone',
        icon: Phone,
        group: 'BASIC',
        needsOptions: false,
        defaultData: () => ({ type: 'phone', ...base('Phone') }),
    },
    {
        type: 'number',
        label: 'Number',
        icon: Hash,
        group: 'BASIC',
        needsOptions: false,
        defaultData: () => ({ type: 'number', ...base('Number') }),
    },
    {
        type: 'password',
        label: 'Password',
        icon: KeySquare,
        group: 'BASIC',
        needsOptions: false,
        defaultData: () => ({ type: 'password', ...base('Password') }),
    },
    {
        type: 'textarea',
        label: 'Textarea',
        icon: AlignLeft,
        group: 'BASIC',
        needsOptions: false,
        defaultData: () => ({ type: 'textarea', ...base('Message') }),
    },
    {
        type: 'select',
        label: 'Select',
        icon: ChevronDownSquare,
        group: 'CHOICE',
        needsOptions: true,
        defaultData: () => ({
            type: 'select',
            ...base('Select'),
            options: [{ label: 'Option 1', value: 'option-1' }],
        }),
    },
    {
        type: 'multiselect',
        label: 'Multi-select',
        icon: List,
        group: 'CHOICE',
        needsOptions: true,
        defaultData: () => ({
            type: 'multiselect',
            ...base('Multi-select'),
            options: [{ label: 'Option 1', value: 'option-1' }],
        }),
    },
    {
        type: 'radio',
        label: 'Radio',
        icon: Circle,
        group: 'CHOICE',
        needsOptions: true,
        defaultData: () => ({
            type: 'radio',
            ...base('Choose one'),
            options: [{ label: 'Option 1', value: 'option-1' }],
        }),
    },
    {
        type: 'checkbox',
        label: 'Checkbox',
        icon: Check,
        group: 'CHOICE',
        needsOptions: false,
        defaultData: () => ({ type: 'checkbox', ...base('Checkbox') }),
    },
    {
        type: 'checkbox_group',
        label: 'Checkbox group',
        icon: CheckSquare,
        group: 'CHOICE',
        needsOptions: true,
        defaultData: () => ({
            type: 'checkbox_group',
            ...base('Choose any'),
            options: [{ label: 'Option 1', value: 'option-1' }],
        }),
    },
    {
        type: 'date',
        label: 'Date',
        icon: Calendar,
        group: 'DATE/TIME',
        needsOptions: false,
        defaultData: () => ({ type: 'date', ...base('Date') }),
    },
    {
        type: 'time',
        label: 'Time',
        icon: Clock,
        group: 'DATE/TIME',
        needsOptions: false,
        defaultData: () => ({ type: 'time', ...base('Time') }),
    },
    {
        type: 'datetime',
        label: 'Date & time',
        icon: CalendarClock,
        group: 'DATE/TIME',
        needsOptions: false,
        defaultData: () => ({ type: 'datetime', ...base('Date & time') }),
    },
    {
        type: 'file',
        label: 'File upload',
        icon: File,
        group: 'FILES',
        needsOptions: false,
        defaultData: () => ({
            type: 'file',
            ...base('Upload a file'),
            validation: {
                required: false,
                min: null,
                max: null,
                file_types: ['pdf', 'doc', 'docx'],
                max_file_size_kb: 5120,
            },
        }),
    },
    {
        type: 'multi_file',
        label: 'Multiple files',
        icon: Files,
        group: 'FILES',
        needsOptions: false,
        defaultData: () => ({
            type: 'multi_file',
            ...base('Upload files'),
            validation: {
                required: false,
                min: null,
                max: null,
                file_types: ['pdf', 'doc', 'docx'],
                max_file_size_kb: 5120,
            },
        }),
    },
    {
        type: 'repeater',
        label: 'Repeatable group',
        icon: Rows3,
        group: 'REPEATER',
        needsOptions: false,
        defaultData: () => ({
            type: 'repeater',
            ...base('Items'),
            options: [{ name: 'name', label: 'Name', type: 'text', required: true }],
        }),
    },
    {
        type: 'hidden',
        label: 'Hidden field',
        icon: EyeOff,
        group: 'ADVANCED',
        needsOptions: false,
        defaultData: () => ({ type: 'hidden', ...base('Hidden') }),
    },
    {
        type: 'url',
        label: 'URL',
        icon: Link2,
        group: 'ADVANCED',
        needsOptions: false,
        defaultData: () => ({ type: 'url', ...base('Website') }),
    },
    {
        type: 'rating',
        label: 'Rating',
        icon: Star,
        group: 'ADVANCED',
        needsOptions: false,
        defaultData: () => ({ type: 'rating', ...base('Rating') }),
    },
    {
        type: 'consent',
        label: 'Consent',
        icon: CheckSquare,
        group: 'ADVANCED',
        needsOptions: false,
        defaultData: () => ({
            type: 'consent',
            ...base('I agree'),
            validation: { required: true, min: null, max: null, file_types: null, max_file_size_kb: null },
        }),
    },
];

export const FORM_FIELD_CATALOG_BY_TYPE: Record<FormFieldType, FormFieldCatalogEntry> = Object.fromEntries(
    FORM_FIELD_CATALOG.map((entry) => [entry.type, entry]),
) as Record<FormFieldType, FormFieldCatalogEntry>;

export const FORM_FIELD_GROUPS: FormFieldCatalogEntry['group'][] = [
    'BASIC',
    'CHOICE',
    'DATE/TIME',
    'FILES',
    'REPEATER',
    'ADVANCED',
];

let fieldCounter = 0;

export function newFormField(type: FormFieldType): FormFieldDef {
    fieldCounter += 1;
    return {
        name: `${type}_${Date.now().toString(36)}${fieldCounter}`,
        ...FORM_FIELD_CATALOG_BY_TYPE[type].defaultData(),
    };
}
