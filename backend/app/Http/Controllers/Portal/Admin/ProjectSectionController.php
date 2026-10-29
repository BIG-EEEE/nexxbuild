<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectSectionRequest;
use App\Models\Project;
use App\Models\ProjectSection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectSectionController extends Controller
{
    public function store(StoreProjectSectionRequest $request, Project $project): RedirectResponse
    {
        $project->sections()->create($request->validated());

        return back()->with('success', 'Section added.');
    }

    public function update(StoreProjectSectionRequest $request, Project $project, ProjectSection $section): RedirectResponse
    {
        abort_unless($section->project_id === $project->id, 404);

        $section->update($request->validated());

        return back()->with('success', 'Section updated.');
    }

    public function destroy(Project $project, ProjectSection $section): RedirectResponse
    {
        $this->authorize('update', $project);
        abort_unless($section->project_id === $project->id, 404);

        $section->delete();

        return back()->with('success', 'Section removed.');
    }

    public function reorder(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:project_sections,id'],
        ]);

        foreach ($request->input('order') as $index => $id) {
            $project->sections()->whereKey($id)->update(['order' => $index]);
        }

        return back();
    }
}
