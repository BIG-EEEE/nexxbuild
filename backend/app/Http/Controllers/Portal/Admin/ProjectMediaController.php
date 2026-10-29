<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectMediaRequest;
use App\Models\Project;
use App\Models\ProjectMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectMediaController extends Controller
{
    public function store(StoreProjectMediaRequest $request, Project $project): RedirectResponse
    {
        $project->media()->create($request->validated());

        return back()->with('success', 'Media added.');
    }

    public function destroy(Project $project, ProjectMedia $medium): RedirectResponse
    {
        $this->authorize('update', $project);
        abort_unless($medium->project_id === $project->id, 404);

        $medium->delete();

        return back()->with('success', 'Media removed.');
    }

    public function reorder(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:project_media,id'],
        ]);

        foreach ($request->input('order') as $index => $id) {
            $project->media()->whereKey($id)->update(['order' => $index]);
        }

        return back();
    }
}
