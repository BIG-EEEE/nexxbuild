<?php

namespace App\Notifications;

use App\Models\ProjectMilestone;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ApprovalRequestedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly ProjectMilestone $milestone) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'approval_requested',
            'project_id' => $this->milestone->project_id,
            'project_slug' => $this->milestone->project->slug,
            'project_name' => $this->milestone->project->name,
            'milestone_id' => $this->milestone->id,
            'milestone_title' => $this->milestone->title,
            'message' => "\"{$this->milestone->title}\" is ready for your review.",
        ];
    }
}
