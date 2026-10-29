<?php

namespace App\Notifications;

use App\Models\ContactSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewInquiryNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly ContactSubmission $submission) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_inquiry',
            'submission_id' => $this->submission->id,
            'message' => "New inquiry from {$this->submission->name}".
                ($this->submission->company ? " ({$this->submission->company})" : '').'.',
        ];
    }
}
