<?php

namespace App\Policies;

use App\Models\ContactSubmission;
use App\Models\User;

class ContactSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-clients');
    }

    public function manage(User $user, ContactSubmission $submission): bool
    {
        return $user->can('manage-clients');
    }
}
