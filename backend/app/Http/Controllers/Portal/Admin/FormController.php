<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFormRequest;
use App\Http\Requests\Admin\UpdateFormRequest;
use App\Models\Form;
use App\Support\Forms\FormFieldSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The M17 Form Builder admin — same "reuse the established shape" posture
 * as PageController: one editor page holding the whole form (settings +
 * steps + fields), saved as a single request rather than a stepwise
 * wizard. Steps/fields are fully replaced on every save (delete then
 * recreate) rather than diffed, the same convention Page/Post's block
 * content already uses — simpler and just as correct since nothing else
 * references a step/field by a stable ID across saves.
 */
class FormController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Form::class);

        return Inertia::render('Portal/Admin/Forms/Index', [
            'forms' => Form::query()
                ->withCount('submissions')
                ->latest('updated_at')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Form::class);

        return Inertia::render('Portal/Admin/Forms/Form');
    }

    public function store(StoreFormRequest $request, FormFieldSanitizer $sanitizer): RedirectResponse
    {
        $form = DB::transaction(function () use ($request, $sanitizer) {
            $form = Form::create($request->safe()->except(['steps', 'fields']));
            $this->syncStepsAndFields($form, $request->input('steps', []), $request->input('fields', []), $sanitizer);

            return $form;
        });

        return to_route('portal.admin.forms.edit', $form)->with('success', 'Form created.');
    }

    public function edit(Form $form): Response
    {
        $this->authorize('update', $form);

        return Inertia::render('Portal/Admin/Forms/Form', [
            'form' => $form->load(['steps', 'fields']),
        ]);
    }

    public function update(UpdateFormRequest $request, Form $form, FormFieldSanitizer $sanitizer): RedirectResponse
    {
        DB::transaction(function () use ($request, $form, $sanitizer) {
            $form->update($request->safe()->except(['steps', 'fields']));
            $form->fields()->delete();
            $form->steps()->delete();
            $this->syncStepsAndFields($form, $request->input('steps', []), $request->input('fields', []), $sanitizer);
        });

        return to_route('portal.admin.forms.index')->with('success', 'Form updated.');
    }

    public function destroy(Form $form): RedirectResponse
    {
        $this->authorize('delete', $form);

        $form->delete();

        return to_route('portal.admin.forms.index')->with('success', 'Form deleted.');
    }

    private function syncStepsAndFields(Form $form, array $rawSteps, array $rawFields, FormFieldSanitizer $sanitizer): void
    {
        $stepIds = [];

        if ($form->is_multistep) {
            foreach (array_values($rawSteps) as $index => $step) {
                if (! is_array($step)) {
                    continue;
                }
                $title = is_string($step['title'] ?? null) ? trim($step['title']) : '';
                if ($title === '') {
                    continue;
                }
                $created = $form->steps()->create([
                    'title' => $title,
                    'description' => is_string($step['description'] ?? null) ? trim($step['description']) : null,
                    'order' => $index,
                ]);
                $stepIds[] = $created->id;
            }
        }

        $fields = $sanitizer->sanitize($rawFields, count($stepIds));

        foreach ($fields as $field) {
            $stepIndex = $field['step_index'];
            unset($field['step_index']);
            $field['form_step_id'] = $stepIndex !== null ? ($stepIds[$stepIndex] ?? null) : null;
            $form->fields()->create($field);
        }
    }
}
