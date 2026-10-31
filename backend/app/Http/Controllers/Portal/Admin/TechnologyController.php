<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTechnologyRequest;
use App\Http\Requests\Admin\UpdateTechnologyRequest;
use App\Models\Technology;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TechnologyController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Technology::class);

        return Inertia::render('Portal/Admin/Technologies/Index', [
            'technologies' => Technology::query()->withCount('services')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreTechnologyRequest $request): RedirectResponse
    {
        Technology::create($request->validated());

        return back()->with('success', 'Technology added.');
    }

    public function update(UpdateTechnologyRequest $request, Technology $technology): RedirectResponse
    {
        $technology->update($request->validated());

        return back()->with('success', 'Technology updated.');
    }

    public function destroy(Technology $technology): RedirectResponse
    {
        $this->authorize('delete', $technology);

        $technology->delete();

        return back()->with('success', 'Technology deleted.');
    }
}
