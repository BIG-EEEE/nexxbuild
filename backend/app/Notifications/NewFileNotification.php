<?php

namespace App\Notifications;

use App\Models\ProjectFile;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewFileNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly ProjectFile $file) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_file',
            'project_id' => $this->file->project_id,
            'project_slug' => $this->file->project->slug,
            'project_name' => $this->file->project->name,
            'file_id' => $this->file->id,
            'filename' => $this->file->original_filename,
            'message' => "New file added to {$this->file->project->name}: {$this->file->original_filename}",
        ];
    }
}
