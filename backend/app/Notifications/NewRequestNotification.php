<?php

namespace App\Notifications;

use App\Models\ProjectRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * A client submitted a new request — staff-facing, distinct from
 * RequestUpdatedNotification (which tells the client their existing
 * request moved). Kept separate so the two directions never share
 * misleading copy ("is now Open" reads wrong for a brand-new request).
 */
class NewRequestNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly ProjectRequest $projectRequest) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_request',
            'project_id' => $this->projectRequest->project_id,
            'project_slug' => $this->projectRequest->project->slug,
            'request_id' => $this->projectRequest->id,
            'request_title' => $this->projectRequest->title,
            'message' => "New request: \"{$this->projectRequest->title}\" — {$this->projectRequest->project->name}.",
        ];
    }
}
