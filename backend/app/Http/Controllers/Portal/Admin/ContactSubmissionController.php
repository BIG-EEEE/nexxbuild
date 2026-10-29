<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Enums\InquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateContactSubmissionStatusRequest;
use App\Models\Client;
use App\Models\ContactSubmission;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactSubmissionController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', ContactSubmission::class);

        return Inertia::render('Portal/Admin/Inquiries/Index', [
            'submissions' => ContactSubmission::query()
                ->with(['pricingPlan:id,name', 'convertedClient:id,name'])
                ->latest()
                ->get(),
        ]);
    }

    public function markHandled(ContactSubmission $contact_submission): RedirectResponse
    {
        $this->authorize('manage', $contact_submission);

        $contact_submission->forceFill(['handled_at' => now()])->save();

        return back()->with('success', 'Marked as handled.');
    }

    /**
     * The lightweight pipeline (M9 §8) — New→Reviewing→Contacted→Proposal,
     * plus the terminal Won/Lost. `handled_at` still just means "someone
     * looked at this," set the first time an inquiry leaves New.
     */
    public function updateStatus(UpdateContactSubmissionStatusRequest $request, ContactSubmission $contact_submission): RedirectResponse
    {
        $status = InquiryStatus::from($request->validated('status'));

        $contact_submission->forceFill([
            'status' => $status,
            'handled_at' => $contact_submission->handled_at ?? now(),
        ])->save();

        return back()->with('success', "Marked as {$status->label()}.");
    }

    /**
     * The public→client journey from M8 §31 — an inquiry becomes a real
     * Client record an admin can then invite to the portal. Deliberately
     * not automatic: someone decides this inquiry is worth converting.
     * Guarded against double-conversion (M9 §8) — a second click must
     * never spawn a duplicate Client for the same inquiry.
     */
    public function convert(ContactSubmission $contact_submission): RedirectResponse
    {
        $this->authorize('manage', $contact_submission);

        if ($contact_submission->converted_client_id) {
            return back()->with('error', 'This inquiry has already been converted to a client.');
        }

        $client = Client::create([
            'name' => $contact_submission->company ?: $contact_submission->name,
            'email' => $contact_submission->email,
        ]);

        $contact_submission->forceFill([
            'handled_at' => $contact_submission->handled_at ?? now(),
            'status' => InquiryStatus::Won,
            'converted_client_id' => $client->id,
        ])->save();

        return redirect()->route('portal.admin.clients.show', $client)
            ->with('success', 'Client created from inquiry.');
    }

    /**
     * Same `viewAny` gate as the inquiry list this exports (M12 §3).
     */
    public function export(): StreamedResponse
    {
        $this->authorize('viewAny', ContactSubmission::class);

        $submissions = ContactSubmission::query()->with('pricingPlan:id,name')->latest()->get();

        return Csv::download(
            'inquiries-'.now()->format('Y-m-d').'.csv',
            ['Name', 'Email', 'Company', 'Service', 'Plan interest', 'Status', 'Submitted at'],
            $submissions->map(fn (ContactSubmission $submission) => [
                $submission->name,
                $submission->email,
                $submission->company,
                $submission->service,
                $submission->pricingPlan?->name,
                $submission->status->value,
                $submission->created_at->toDateTimeString(),
            ]),
        );
    }
}
