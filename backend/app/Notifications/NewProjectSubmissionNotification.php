<?php

namespace App\Notifications;

use App\Models\FormSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewProjectSubmissionNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly FormSubmission $submission) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $projectType = $this->submission->data['project_type'] ?? null;
        $projectName = $this->submission->data['project_name'] ?? null;

        return [
            'type' => 'new_project_submission',
            'submission_id' => $this->submission->id,
            'form_id' => $this->submission->form_id,
            'message' => 'New project request'.
                ($projectName ? ": {$projectName}" : '').
                ($projectType ? " ({$projectType})" : '').'.',
        ];
    }
}
