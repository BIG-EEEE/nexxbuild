<?php

namespace App\Models;

use Database\Factories\FormFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name', 'slug', 'description', 'is_multistep', 'status',
    'success_message', 'redirect_url',
    'notify_admin', 'admin_recipient_emails', 'send_confirmation', 'confirmation_subject', 'confirmation_message',
    'recaptcha_enabled',
])]
class Form extends Model
{
    /** @use HasFactory<FormFactory> */
    use HasFactory;

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected function casts(): array
    {
        return [
            'is_multistep' => 'boolean',
            'notify_admin' => 'boolean',
            'send_confirmation' => 'boolean',
            'recaptcha_enabled' => 'boolean',
        ];
    }

    /**
     * @return HasMany<FormStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(FormStep::class)->orderBy('order');
    }

    /**
     * @return HasMany<FormField, $this>
     */
    public function fields(): HasMany
    {
        return $this->hasMany(FormField::class)->orderBy('order');
    }

    /**
     * @return HasMany<FormSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * @return list<string>
     */
    public function recipientEmails(): array
    {
        if (filled($this->admin_recipient_emails)) {
            return collect(explode(',', $this->admin_recipient_emails))
                ->map(fn ($e) => trim($e))
                ->filter()
                ->values()
                ->all();
        }

        // No explicit recipients configured — falls back to every staff
        // member who could plausibly manage the website, same "no dead
        // configuration" posture as the rest of this app. Queried through
        // the roles relation directly, not Spatie's `role()` scope, which
        // throws RoleDoesNotExist if either role hasn't been seeded yet —
        // a real visitor's submission must never 500 on that.
        return User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Super Admin', 'Admin']))
            ->pluck('email')->all();
    }
}
