<?php

namespace App\Policies;

use App\Models\Faq;
use App\Models\User;

class FaqPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function view(User $user, Faq $faq): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, Faq $faq): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, Faq $faq): bool
    {
        return $user->can('manage-website');
    }
}
