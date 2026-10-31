<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Project;
use App\Models\ProjectActivity;
use App\Support\Forms\FormFieldTypes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FormSubmissionController extends Controller
{
    public function index(Form $form): Response
    {
        $this->authorize('viewAny', FormSubmission::class);

        return Inertia::render('Portal/Admin/Forms/Submissions/Index', [
            'form' => $form,
            'submissions' => $form->submissions()
                ->latest()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function show(Form $form, FormSubmission $submission): Response
    {
        $this->authorize('view', $submission);
        abort_unless($submission->form_id === $form->id, 404);

        return Inertia::render('Portal/Admin/Forms/Submissions/Show', [
            'form' => $form->load('fields'),
            'submission' => $submission->load(['client:id,name', 'user:id,name']),
        ]);
    }

    public function updateStatus(Request $request, Form $form, FormSubmission $submission): RedirectResponse
    {
        $this->authorize('update', $submission);
        abort_unless($submission->form_id === $form->id, 404);

        $validated = $request->validate([
            // 'needs_info' and 'converted' are additive — every other form
            // built through the admin Form Builder still only ever sees
            // its original four statuses in practice, this just widens
            // what's technically allowed so the project-discovery
            // pipeline (Submitted → Under Review → Needs Info → Approved
            // → Converted → Archived) has somewhere to put those two
            // extra states without a schema change.
            'status' => ['required', Rule::in(['new', 'in_review', 'needs_info', 'processed', 'converted', 'archived'])],
        ]);

        $submission->update($validated);

        return back()->with('success', 'Submission updated.');
    }

    /**
     * Turns a project-requirements submission into a real Project, the
     * same construction shape ProjectController::store() uses (Project
     * created inquiry-status, activity logged), so a converted request
     * shows up exactly like any other project from that point on.
     */
    public function convertToProject(Form $form, FormSubmission $submission, Request $request): RedirectResponse
    {
        $this->authorize('update', $submission);
        abort_unless($submission->form_id === $form->id, 404);

        if ($submission->converted_project_id) {
            return back()->with('error', 'This request has already been converted.');
        }

        $data = $submission->data;
        $name = is_string($data['project_name'] ?? null) && $data['project_name'] !== ''
            ? $data['project_name']
            : "Project request #{$submission->id}";

        $project = Project::create([
            'slug' => $this->uniqueSlug($name),
            'name' => $name,
            'client_id' => $submission->client_id,
            'status' => 'inquiry',
            'summary' => is_string($data['project_summary'] ?? null) ? Str::limit($data['project_summary'], 500, '') : null,
            'budget' => is_string($data['budget_range'] ?? null) ? $data['budget_range'] : null,
        ]);

        ProjectActivity::record(
            project: $project,
            type: ProjectActivity::PROJECT_CREATED,
            description: "Created from project request #{$submission->id}.",
            causer: $request->user(),
        );

        $submission->update(['status' => 'converted', 'converted_project_id' => $project->id]);

        return to_route('portal.admin.website.projects.edit', $project)
            ->with('success', 'Converted to a new project.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'project';
        $slug = $base;
        $suffix = 2;

        while (Project::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    public function destroy(Form $form, FormSubmission $submission): RedirectResponse
    {
        $this->authorize('delete', $submission);
        abort_unless($submission->form_id === $form->id, 404);

        $submission->delete();

        return back()->with('success', 'Submission deleted.');
    }

    /**
     * The only way to reach an uploaded file — authenticated,
     * permission-gated, and cross-checks the field name is one this
     * submission actually stored a path under (M17 §32: never a
     * predictable public URL).
     */
    public function downloadFile(Request $request, Form $form, FormSubmission $submission, string $field): StreamedResponse
    {
        $this->authorize('view', $submission);
        abort_unless($submission->form_id === $form->id, 404);

        $formField = $form->fields->firstWhere('name', $field);
        abort_unless($formField && in_array($formField->type, FormFieldTypes::FILE_TYPES, true), 404);

        $stored = $submission->data[$field] ?? null;

        if ($formField->type === 'multi_file') {
            $index = (int) $request->integer('index');
            $path = is_array($stored) ? ($stored[$index] ?? null) : null;
        } else {
            $path = $stored;
        }

        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, Str::afterLast($path, '/'));
    }

    /**
     * The repeater equivalent of downloadFile — a file living inside one
     * row of a repeater field (e.g. Portfolio Project #2's second image),
     * addressed by field name + row index + sub-field name so it can
     * never be confused with another row's file of the same sub-field.
     */
    public function downloadRepeaterFile(
        Request $request,
        Form $form,
        FormSubmission $submission,
        string $field,
        int $row,
        string $subField,
    ): StreamedResponse {
        $this->authorize('view', $submission);
        abort_unless($submission->form_id === $form->id, 404);

        $formField = $form->fields->firstWhere('name', $field);
        abort_unless($formField && $formField->type === 'repeater', 404);

        $subDef = collect((array) $formField->options)->firstWhere('name', $subField);
        abort_unless($subDef && in_array($subDef['type'], FormFieldTypes::FILE_TYPES, true), 404);

        $rowData = $submission->data[$field][$row] ?? null;
        $stored = is_array($rowData) ? ($rowData[$subField] ?? null) : null;

        if ($subDef['type'] === 'multi_file') {
            $index = (int) $request->integer('index');
            $path = is_array($stored) ? ($stored[$index] ?? null) : null;
        } else {
            $path = $stored;
        }

        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, Str::afterLast($path, '/'));
    }
}
