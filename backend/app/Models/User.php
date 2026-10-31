<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'client_id', 'slug', 'bio', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    /**
     * Public author URLs (`/blog/author/{slug}`) need a stable segment, but
     * this is never an admin-typed field (M13 §4) — generated once, the
     * first time this user is actually assigned as a post's author.
     */
    public function ensureAuthorSlug(): string
    {
        if ($this->slug) {
            return $this->slug;
        }

        $base = Str::slug($this->name) ?: 'author';
        $slug = $base;
        $suffix = 1;

        while (self::query()->where('slug', $slug)->where('id', '!=', $this->id)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        $this->update(['slug' => $slug]);

        return $slug;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function isClient(): bool
    {
        return $this->hasRole('Client');
    }

    /**
     * @return HasMany<ProjectAssignment, $this>
     */
    public function projectAssignments(): HasMany
    {
        return $this->hasMany(ProjectAssignment::class);
    }

    /**
     * The "My Work" surface (M9 §6) reads from this — every project this
     * staff member is actually on the team for.
     *
     * @return BelongsToMany<Project, $this>
     */
    public function assignedProjects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_assignments')
            ->withPivot('role', 'assigned_by')
            ->withTimestamps();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
