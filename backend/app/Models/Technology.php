<?php

namespace App\Models;

use App\Models\Concerns\NotifiesFrontend;
use Database\Factories\TechnologyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['slug', 'name', 'icon', 'category', 'logo_path', 'description', 'order', 'is_active'])]
class Technology extends Model
{
    /** @use HasFactory<TechnologyFactory> */
    use HasFactory, NotifiesFrontend;

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return list<string> A technology appears inside services and projects, so both lists refresh. */
    public function frontendTags(): array
    {
        return ['services', 'projects', 'sitemap'];
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class);
    }
}
