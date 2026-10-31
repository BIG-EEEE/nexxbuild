<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Mail\FormSubmissionAdminMail;
use App\Mail\FormSubmissionConfirmationMail;
use App\Models\Form;
use App\Models\FormField;
use App\Models\FormSubmission;
use App\Models\User;
use App\Notifications\NewProjectSubmissionNotification;
use App\Services\Forms\FormUploadService;
use App\Services\Security\RecaptchaService;
use App\Support\Forms\FormFieldTypes;
use App\Support\Forms\FormSubmissionValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The one public submission endpoint every embedded form (M17 §33) posts
 * to, keyed by the form's slug. Layered spam protection, same posture as
 * StoreContactRequest (M13): honeypot, CSRF (framework-level), rate
 * limiting (route middleware), optional reCAPTCHA — never relies on
 * CAPTCHA alone.
 */
class FormSubmissionController extends Controller
{
    public function store(
        Request $request,
        Form $form,
        FormSubmissionValidator $validator,
        FormUploadService $uploads,
        RecaptchaService $recaptcha,
    ): RedirectResponse {
        abort_unless($form->status === 'active', 404);

        // Honeypot — a field never rendered visibly, filled only by bots.
        // Fail silently (behave like a success) rather than reveal
        // detection, same posture as StoreContactRequest's `website` field.
        if (filled($request->input('_hp'))) {
            return back()->with('success', $form->success_message ?: 'Thank you — your submission was received.');
        }

        if ($form->recaptcha_enabled && ! $recaptcha->verify($request->input('recaptcha_token'), 'form_submit')) {
            throw ValidationException::withMessages([
                'recaptcha_token' => 'We could not verify you are human. Please try again.',
            ]);
        }

        $data = $validator->validate($form, $request);

        foreach ($form->fields as $field) {
            if ($field->type === 'repeater') {
                $data[$field->name] = $this->storeRepeaterFiles($field, $data[$field->name] ?? [], $uploads, $form->id);

                continue;
            }

            if (! in_array($field->type, FormFieldTypes::FILE_TYPES, true)) {
                continue;
            }

            if ($field->type === 'file' && $request->hasFile($field->name)) {
                $data[$field->name] = $uploads->store($request->file($field->name), $form->id);
            } elseif ($field->type === 'multi_file' && $request->hasFile($field->name)) {
                $data[$field->name] = collect($request->file($field->name))
                    ->filter(fn ($f) => $f instanceof UploadedFile)
                    ->map(fn (UploadedFile $f) => $uploads->store($f, $form->id))
                    ->values()->all();
            } else {
                unset($data[$field->name]);
            }
        }

        $user = $request->user();

        $submission = FormSubmission::create([
            'form_id' => $form->id,
            'user_id' => $user?->id,
            'client_id' => $user?->client_id,
            'data' => $data,
            'ip_address' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
        ]);

        // Scoped to this one form by slug, not every form — an admin's
        // generic contact/lead form shouldn't start paging staff through
        // the project-discovery notification channel.
        if ($form->slug === 'start-a-project') {
            $staff = User::whereIn('email', $form->recipientEmails())->get();
            foreach ($staff as $staffUser) {
                $staffUser->notify(new NewProjectSubmissionNotification($submission));
            }
        }

        // A real submission must never crash on a missing dependency —
        // an empty recipient list (no explicit recipients configured AND
        // no user currently holds a staff role) would otherwise make
        // Mail::to([])->send() throw and 500 the whole request.
        $recipients = $form->notify_admin ? $form->recipientEmails() : [];

        if ($recipients !== []) {
            $this->sendMailSafely(fn () => Mail::to($recipients)->send(new FormSubmissionAdminMail($submission)));
        }

        if ($form->send_confirmation) {
            $emailField = $form->fields->firstWhere('type', 'email');
            $submitterEmail = $emailField ? ($data[$emailField->name] ?? null) : null;

            if (filled($submitterEmail)) {
                $this->sendMailSafely(fn () => Mail::to($submitterEmail)->send(new FormSubmissionConfirmationMail($form)));
            }
        }

        if ($form->redirect_url) {
            return redirect($form->redirect_url);
        }

        return back()
            ->with('success', $form->success_message ?: 'Thank you — your submission was received.')
            ->with('submissionId', $submission->id);
    }

    /**
     * The submission itself must already be saved by the time this runs:
     * a broken mail transport (an unreachable or misconfigured SMTP
     * mailbox, same failure mode OtpService already guards against) is
     * never a reason to tell a real visitor their message wasn't
     * received when it was. Logged via report() so it still surfaces to
     * whoever monitors application errors.
     */
    private function sendMailSafely(callable $send): void
    {
        try {
            $send();
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Stores any uploaded files nested inside a repeater's rows, keeping
     * each row's files in their own `form-uploads/{form}/{field}/{row}`
     * sub-directory so, e.g., Portfolio Project #2's files can never be
     * confused with Project #1's on disk, not just in the JSON structure.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function storeRepeaterFiles(FormField $field, array $rows, FormUploadService $uploads, int $formId): array
    {
        $fileSubFields = collect((array) $field->options)
            ->filter(fn ($sub) => in_array($sub['type'], FormFieldTypes::FILE_TYPES, true));

        if ($fileSubFields->isEmpty()) {
            return $rows;
        }

        foreach ($rows as $rowIndex => &$row) {
            foreach ($fileSubFields as $sub) {
                $value = $row[$sub['name']] ?? null;
                $subDirectory = "{$field->name}/{$rowIndex}";

                if ($sub['type'] === 'file' && $value instanceof UploadedFile) {
                    $row[$sub['name']] = $uploads->store($value, $formId, $subDirectory);
                } elseif ($sub['type'] === 'multi_file' && is_array($value)) {
                    $row[$sub['name']] = collect($value)
                        ->filter(fn ($f) => $f instanceof UploadedFile)
                        ->map(fn (UploadedFile $f) => $uploads->store($f, $formId, $subDirectory))
                        ->values()->all();
                } else {
                    unset($row[$sub['name']]);
                }
            }
        }

        return $rows;
    }
}
