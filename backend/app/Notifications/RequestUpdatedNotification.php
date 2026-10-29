<?php

namespace App\Notifications;

use App\Models\ProjectRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RequestUpdatedNotification extends Notification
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
            'type' => 'request_updated',
            'project_id' => $this->projectRequest->project_id,
            'request_id' => $this->projectRequest->id,
            'request_title' => $this->projectRequest->title,
            'status' => $this->projectRequest->status->value,
            'message' => "\"{$this->projectRequest->title}\" is now {$this->projectRequest->status->label()}.",
        ];
    }
}
