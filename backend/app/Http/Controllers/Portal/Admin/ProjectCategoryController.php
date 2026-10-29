<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectCategoryRequest;
use App\Http\Requests\Admin\UpdateProjectCategoryRequest;
use App\Models\ProjectCategory;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ProjectCategoryController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', ProjectCategory::class);

        return Inertia::render('Portal/Admin/ProjectCategories/Index', [
            'categories' => ProjectCategory::query()->withCount('projects')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreProjectCategoryRequest $request): RedirectResponse
    {
        ProjectCategory::create($request->validated());

        return back()->with('success', 'Category added.');
    }

    public function update(UpdateProjectCategoryRequest $request, ProjectCategory $project_category): RedirectResponse
    {
        $project_category->update($request->validated());

        return back()->with('success', 'Category updated.');
    }

    public function destroy(ProjectCategory $project_category): RedirectResponse
    {
        $this->authorize('delete', $project_category);

        $project_category->delete();

        return back()->with('success', 'Category deleted.');
    }
}
