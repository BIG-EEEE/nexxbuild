<?php

namespace App\Policies;

use App\Models\Form;
use App\Models\User;

class FormPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function view(User $user, Form $form): bool
    {
        return $user->can('manage-website');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, Form $form): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, Form $form): bool
    {
        return $user->can('manage-website');
    }
}
