<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

/**
 * Gated on `manage-website`, not `manage-settings` — Media is a content
 * tool every content-managing role needs (Admins already upload images for
 * projects/services/testimonials), not a platform-identity control like
 * branding/navigation/SEO defaults (M6 §15 judgment call, documented in the
 * M6 report).
 */
class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function view(User $user, Media $media): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, Media $media): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, Media $media): bool
    {
        return $user->can('manage-website');
    }
}
