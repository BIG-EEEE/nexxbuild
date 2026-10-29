<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** One attempt to tell the frontend that content changed. Holds no secret and no request body. */
#[Fillable(['tags', 'subject_type', 'subject_slug', 'action', 'status', 'http_status', 'error', 'attempts'])]
class PublishEvent extends Model
{
    protected function casts(): array
    {
        return ['tags' => 'array'];
    }
}
