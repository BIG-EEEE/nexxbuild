<?php

namespace App\Models;

use App\Models\Concerns\NotifiesFrontend;
use Database\Factories\FaqFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['question', 'answer', 'status', 'order', 'faqable_type', 'faqable_id'])]
class Faq extends Model
{
    /** @use HasFactory<FaqFactory> */
    use HasFactory, NotifiesFrontend;

    /** @return list<string> */
    public function frontendTags(): array
    {
        return ['services'];
    }

    public function faqable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeGlobal(Builder $query): Builder
    {
        return $query->whereNull('faqable_id')->whereNull('faqable_type');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('id');
    }
}
