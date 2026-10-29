<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectFileRequest;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectFile;
use App\Notifications\NewFileNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class ProjectFileController extends Controller
{
    public function store(StoreProjectFileRequest $request, Project $project): RedirectResponse
    {
        $uploaded = $request->file('file');

        $path = $uploaded->store('project-files', 'local');

        $file = $project->files()->create([
            'uploaded_by' => $request->user()->id,
            'disk' => 'local',
            'path' => $path,
            'original_filename' => $uploaded->getClientOriginalName(),
            'mime_type' => $uploaded->getClientMimeType(),
            'size' => $uploaded->getSize(),
            'category' => $request->validated('category'),
            'client_visible' => $request->boolean('client_visible', true),
        ]);

        ProjectActivity::record(
            project: $project,
            type: ProjectActivity::FILE_UPLOADED,
            description: "File added: {$file->original_filename}",
            causer: $request->user(),
            subject: $file,
        );

        if ($file->client_visible) {
            $recipients = $project->client?->users;

            if ($recipients && $recipients->isNotEmpty()) {
                Notification::send($recipients, new NewFileNotification($file));
            }
        }

        return back()->with('success', 'File uploaded.');
    }

    /**
     * `$project` is declared even though unused — see the matching note on
     * ProjectMilestoneController::update() for why a nested route needs
     * every URI segment bound by name.
     */
    public function destroy(Project $project, ProjectFile $project_file): RedirectResponse
    {
        $this->authorize('delete', $project_file);

        Storage::disk($project_file->disk)->delete($project_file->path);
        $project_file->delete();

        return back()->with('success', 'File removed.');
    }
}
