<?php

namespace App\Http\Requests\Admin;

use App\Enums\InquiryStatus;
use App\Models\ContactSubmission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContactSubmissionStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var ContactSubmission $contact_submission */
        $contact_submission = $this->route('contact_submission');

        return $this->user()->can('manage', $contact_submission);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(InquiryStatus::values())],
        ];
    }
}
