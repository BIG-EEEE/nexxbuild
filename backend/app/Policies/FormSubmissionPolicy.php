<?php

namespace App\Policies;

use App\Models\FormSubmission;
use App\Models\User;

class FormSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function view(User $user, FormSubmission $submission): bool
    {
        return $user->can('manage-website');
    }

    public function update(User $user, FormSubmission $submission): bool
    {
        return $user->can('manage-website');
    }

    public function delete(User $user, FormSubmission $submission): bool
    {
        return $user->can('manage-website');
    }

    /**
     * A client user may view their own submitted project request — same
     * "separate method from the admin-gated `view`" convention as
     * ProjectPolicy::viewAsClient.
     */
    public function viewAsClient(User $user, FormSubmission $submission): bool
    {
        return $user->isClient()
            && $user->client_id !== null
            && $user->client_id === $submission->client_id;
    }
}
