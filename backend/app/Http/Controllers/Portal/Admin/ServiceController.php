<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreServiceRequest;
use App\Http\Requests\Admin\UpdateServiceRequest;
use App\Models\Service;
use App\Models\Technology;
use App\Support\Publishing\PublishChecks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    /** Fields that are not columns of the services table. */
    private const NOT_COLUMNS = ['technology_ids', 'technology_labels', 'seo', 'mark_content_updated'];

    public function index(): Response
    {
        $this->authorize('viewAny', Service::class);

        return Inertia::render('Portal/Admin/Services/Index', [
            'services' => Service::query()
                ->withCount(['technologies', 'faqs'])
                ->ordered()
                ->get(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Service::class);

        return Inertia::render('Portal/Admin/Services/Form', [
            'technologies' => Technology::query()->orderBy('name')->get(),
            'otherServices' => $this->otherServices(null),
            'checks' => [],
        ]);
    }

    public function store(StoreServiceRequest $request): RedirectResponse
    {
        $service = Service::create($this->columns($request));

        $this->syncTechnologies($service, $request);
        $this->saveSeo($service, $request->input('seo'));

        return to_route('portal.admin.services.index')->with('success', 'Service created.');
    }

    public function edit(Service $service): Response
    {
        $this->authorize('update', $service);

        return Inertia::render('Portal/Admin/Services/Form', [
            'service' => $service->load('technologies', 'seo'),
            'technologies' => Technology::query()->orderBy('name')->get(),
            'otherServices' => $this->otherServices($service),
            'checks' => PublishChecks::forService($service),
        ]);
    }

    public function update(UpdateServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($this->columns($request));

        $this->syncTechnologies($service, $request);
        $this->saveSeo($service, $request->input('seo'));

        return to_route('portal.admin.services.index')->with('success', 'Service updated.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $this->authorize('delete', $service);

        $service->delete();

        return to_route('portal.admin.services.index')->with('success', 'Service deleted.');
    }

    /**
     * Persist a new order after an admin drags/re-sequences the service list.
     */
    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Service::class);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer', 'exists:services,id'],
        ]);

        foreach ($request->input('order') as $index => $id) {
            Service::whereKey($id)->update(['order' => $index]);
        }

        return back();
    }

    /**
     * Column values from the validated request. "What is included" (`outcomes`) is kept equal to the
     * deliverable titles so anything still reading the older list stays consistent.
     *
     * @return array<string, mixed>
     */
    private function columns(Request $request): array
    {
        $data = $request->safe()->except(self::NOT_COLUMNS);

        foreach (['hero_intro', 'problems', 'related_services'] as $list) {
            if (array_key_exists($list, $data)) {
                $data[$list] = array_values(array_filter((array) $data[$list], static fn ($v) => filled($v)));
            }
        }
        foreach (['deliverables', 'process_steps'] as $pairs) {
            if (array_key_exists($pairs, $data)) {
                $data[$pairs] = array_values(array_filter(
                    array_map(static fn ($p) => ['title' => trim((string) ($p['title'] ?? '')), 'description' => trim((string) ($p['description'] ?? ''))], (array) $data[$pairs]),
                    static fn ($p) => $p['title'] !== '' && $p['description'] !== '',
                ));
            }
        }
        if (! empty($data['deliverables'])) {
            $data['outcomes'] = array_column($data['deliverables'], 'title');
        }
        if (array_key_exists('process_steps', $data) && $data['process_steps'] === []) {
            $data['process_steps'] = null; // null = the shared engagement steps
        }
        if ($request->boolean('mark_content_updated')) {
            $data['content_updated_at'] = now();
        }

        return $data;
    }

    /** Keeps the editor's order and each technology's version label. */
    private function syncTechnologies(Service $service, Request $request): void
    {
        $labels = (array) $request->input('technology_labels', []);
        $sync = [];

        foreach (array_values((array) $request->input('technology_ids', [])) as $position => $id) {
            $label = trim((string) ($labels[$id] ?? ''));
            $sync[(int) $id] = ['label' => $label !== '' ? $label : null, 'position' => $position];
        }

        $service->technologies()->sync($sync);
    }

    /**
     * Saves exactly what the form sent. An emptied field is stored as empty (the earlier version
     * filtered blanks out, so a field could never be cleared).
     *
     * @param  array<string, mixed>|null  $seo
     */
    private function saveSeo(Service $service, ?array $seo): void
    {
        if ($seo === null) {
            return;
        }

        $fields = ['title', 'description', 'canonical_url', 'og_image', 'robots', 'og_title', 'og_description', 'og_image_alt', 'og_image_width', 'og_image_height'];
        $values = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $seo)) {
                $values[$field] = $seo[$field] === '' ? null : $seo[$field];
            }
        }
        // `robots` is NOT NULL with a default: an empty box means "use the default".
        if (array_key_exists('robots', $values) && $values['robots'] === null) {
            $values['robots'] = 'index,follow';
        }

        $service->seo()->updateOrCreate([], $values);
    }

    /** @return list<array{slug: string, name: string}> */
    private function otherServices(?Service $current): array
    {
        return Service::query()
            ->when($current, fn ($q) => $q->whereKeyNot($current->getKey()))
            ->ordered()
            ->get(['slug', 'name'])
            ->map(static fn (Service $s) => ['slug' => $s->slug, 'name' => $s->name])
            ->all();
    }
}
