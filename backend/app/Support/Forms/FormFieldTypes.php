<?php

namespace App\Support\Forms;

/**
 * The closed field-type vocabulary (M17) — same "fixed list, not
 * open-ended" posture as App\Support\Blog\BlockTypes.
 */
class FormFieldTypes
{
    public const ALL = [
        'text', 'email', 'phone', 'number', 'password', 'textarea',
        'select', 'multiselect', 'radio', 'checkbox', 'checkbox_group',
        'date', 'time', 'datetime',
        'file', 'multi_file',
        'hidden', 'url', 'rating', 'consent',
        'repeater',
    ];

    /** Types whose `options` array (label/value pairs) is meaningful. */
    public const CHOICE_TYPES = ['select', 'multiselect', 'radio', 'checkbox_group'];

    /** Types that accept an uploaded file rather than a text value. */
    public const FILE_TYPES = ['file', 'multi_file'];

    /**
     * Sub-field types a repeater row may contain — every scalar/file type
     * except `repeater` itself (no nesting) and `hidden`/`consent`, which
     * are meaningless inside a repeated row.
     */
    public const REPEATER_SUB_TYPES = [
        'text', 'email', 'phone', 'number', 'textarea',
        'select', 'multiselect', 'radio', 'checkbox', 'checkbox_group',
        'date', 'url', 'rating',
        'file', 'multi_file',
    ];

    public const WIDTHS = ['full', 'half'];

    public const CONDITIONAL_OPERATORS = ['equals', 'not_equals', 'contains', 'selected', 'greater_than', 'less_than'];
}
