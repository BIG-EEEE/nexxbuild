<?php

namespace App\Notifications;

use App\Models\ProjectMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewMessageNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly ProjectMessage $message) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $author = $this->message->author;

        return [
            'type' => 'new_message',
            'project_id' => $this->message->project_id,
            'project_slug' => $this->message->project->slug,
            'project_name' => $this->message->project->name,
            'author_name' => is_null($author) ? 'Someone' : $author->name,
            'message' => 'New message on '.$this->message->project->name,
        ];
    }
}
