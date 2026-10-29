<?php

namespace App\Services\Search\Providers\Portal;

use App\Contracts\Search\PortalSearchProvider;
use App\Models\FormSubmission;
use App\Models\User;

/**
 * Submission answers are per-form dynamic field data (M17 Form Builder) —
 * there's no fixed "title" column to match against, so the term is matched
 * against the raw JSON blob and the submitting form's name. The result
 * label deliberately never echoes back which field/value matched (the
 * model itself documents this as sensitive business data) — just enough
 * to identify and open the right submission, exactly like clicking into it
 * from the form's own submissions list would show at a glance.
 */
class FormSubmissionSearchProvider implements PortalSearchProvider
{
    private const LIMIT = 6;

    public function category(): string
    {
        return 'Form Submissions';
    }

    public function authorize(User $user): bool
    {
        return $user->can('manage-website');
    }

    public function search(User $user, string $term): array
    {
        return FormSubmission::query()
            ->with('form:id,name')
            ->where(fn ($q) => $q->where('data', 'like', "%{$term}%")
                ->orWhereHas('form', fn ($fq) => $fq->where('name', 'like', "%{$term}%")))
            ->latest()
            ->limit(self::LIMIT)
            ->get()
            ->filter(fn (FormSubmission $s) => $s->form !== null)
            ->map(fn (FormSubmission $s) => [
                'title' => "Submission #{$s->id} — {$s->form->name}",
                'subtitle' => ucfirst(str_replace('_', ' ', $s->status)).' · '.$s->created_at->format('M j, Y'),
                'url' => "/portal/admin/forms/{$s->form_id}/submissions/{$s->id}",
            ])
            ->values()
            ->all();
    }
}
