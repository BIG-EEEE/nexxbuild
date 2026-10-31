<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'form_id', 'form_step_id', 'type', 'name', 'label', 'placeholder',
    'help_text', 'options', 'validation', 'conditional_logic', 'width', 'order',
])]
class FormField extends Model
{
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'validation' => 'array',
            'conditional_logic' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    /**
     * @return BelongsTo<FormStep, $this>
     */
    public function step(): BelongsTo
    {
        return $this->belongsTo(FormStep::class, 'form_step_id');
    }
}
