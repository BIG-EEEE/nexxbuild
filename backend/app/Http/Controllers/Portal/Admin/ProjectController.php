<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProjectRequest;
use App\Http\Requests\Admin\UpdateProjectRequest;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\Technology;
use App\Support\Publishing\PublishChecks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Project::class);

        return Inertia::render('Portal/Admin/Projects/Index', [
            'projects' => Project::query()
                ->with('client:id,name')
                ->withCount(['media', 'sections', 'testimonials'])
                ->orderBy('order')
                ->orderByDesc('created_at')
                ->get(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Project::class);

        return Inertia::render('Portal/Admin/Projects/Form', $this->formLookups());
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $project = Project::create($this->columns($request, null));

        $this->syncRelations($project, $request);

        ProjectActivity::record(
            project: $project,
            type: ProjectActivity::PROJECT_CREATED,
            description: 'Project created.',
            causer: $request->user(),
        );

        return to_route('portal.admin.website.projects.edit', $project)->with('success', 'Project created.');
    }

    public function edit(Project $project): Response
    {
        $this->authorize('update', $project);

        return Inertia::render('Portal/Admin/Projects/Form', [
            'project' => $project->load([
                'categories', 'technologies', 'services', 'media', 'sections', 'testimonials', 'seo', 'client:id,name',
            ]),
            'checks' => PublishChecks::forProject($project),
            ...$this->formLookups(),
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $previousStatus = $project->status;

        $project->update($this->columns($request, $project));

        if ($previousStatus !== $project->status) {
            ProjectActivity::record(
                project: $project,
                type: ProjectActivity::STATUS_CHANGED,
                description: "Status changed to {$project->status->label()}.",
                causer: $request->user(),
            );
        }

        $this->syncRelations($project, $request);

        return to_route('portal.admin.website.projects.edit', $project)->with('success', 'Project updated.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        $project->delete();

        return to_route('portal.admin.website.projects.index')->with('success', 'Project deleted.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Project::class);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:projects,id'],
        ]);

        foreach ($request->input('order') as $index => $id) {
            Project::whereKey($id)->update(['order' => $index]);
        }

        return back();
    }

    /** Fields of the request that are not columns of the projects table. */
    private const NOT_COLUMNS = [
        'category_ids', 'technology_ids', 'service_ids', 'seo',
        'technology_labels', 'permission_recorded', 'mark_content_updated',
    ];

    /**
     * Column values from the validated request.
     *
     * Publication permission: ticking "permission recorded" stamps the time once; unticking clears it,
     * which hides the project from the public API at once. In headless mode a public project with no
     * publish date gets one, because the API only serves projects dated in the past.
     *
     * @return array<string, mixed>
     */
    private function columns(StoreProjectRequest|UpdateProjectRequest $request, ?Project $existing): array
    {
        $data = $request->safe()->except(self::NOT_COLUMNS);

        foreach (['context', 'solution', 'outcomes'] as $list) {
            if (array_key_exists($list, $data)) {
                $data[$list] = array_values(array_filter((array) $data[$list], static fn ($v) => filled($v)));
            }
        }
        if (array_key_exists('work', $data)) {
            $data['work'] = array_values(array_filter(
                array_map(static fn ($w) => ['title' => trim((string) ($w['title'] ?? '')), 'description' => trim((string) ($w['description'] ?? ''))], (array) $data['work']),
                static fn ($w) => $w['title'] !== '' && $w['description'] !== '',
            ));
        }

        if ($request->has('permission_recorded')) {
            $data['permission_recorded_at'] = $request->boolean('permission_recorded')
                ? ($existing?->permission_recorded_at ?? now())
                : null;
        }
        if ($request->boolean('mark_content_updated')) {
            $data['content_updated_at'] = now();
        }
        if (config('cms.headless') && ($data['is_public'] ?? false) && blank($data['published_at'] ?? $existing?->published_at)) {
            $data['published_at'] = now();
        }

        return $data;
    }

    private function syncRelations(Project $project, StoreProjectRequest|UpdateProjectRequest $request): void
    {
        $project->categories()->sync($request->input('category_ids', []));
        $project->services()->sync($request->input('service_ids', []));

        // Keep the editor's order and each technology's version label.
        $labels = (array) $request->input('technology_labels', []);
        $technologies = [];
        foreach (array_values((array) $request->input('technology_ids', [])) as $position => $id) {
            $label = trim((string) ($labels[$id] ?? ''));
            $technologies[(int) $id] = ['label' => $label !== '' ? $label : null, 'position' => $position];
        }
        $project->technologies()->sync($technologies);

        if (is_array($seo = $request->input('seo'))) {
            $fields = ['title', 'description', 'canonical_url', 'og_image', 'robots', 'og_title', 'og_description', 'og_image_alt', 'og_image_width', 'og_image_height'];
            $values = [];
            foreach ($fields as $field) {
                if (array_key_exists($field, $seo)) {
                    $values[$field] = $seo[$field] === '' ? null : $seo[$field];
                }
            }
            if (array_key_exists('robots', $values) && $values['robots'] === null) {
                $values['robots'] = 'index,follow'; // NOT NULL column: an empty box means the default
            }
            $project->seo()->updateOrCreate([], $values);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formLookups(): array
    {
        return [
            'clients' => Client::query()->orderBy('name')->get(['id', 'name']),
            'categories' => ProjectCategory::query()->orderBy('name')->get(),
            'technologies' => Technology::query()->orderBy('name')->get(),
            'services' => Service::query()->orderBy('name')->get(['id', 'name']),
        ];
    }
}
