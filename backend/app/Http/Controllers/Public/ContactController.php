<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactRequest;
use App\Models\ContactSubmission;
use App\Models\User;
use App\Notifications\NewInquiryNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;

class ContactController extends Controller
{
    public function store(StoreContactRequest $request): RedirectResponse
    {
        $validated = $request->safe()->except('website');

        $submission = ContactSubmission::create([
            ...$validated,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        $staff = User::permission('view-clients')->get();
        if ($staff->isNotEmpty()) {
            Notification::send($staff, new NewInquiryNotification($submission));
        }

        return back()->with('status', 'sent');
    }
}
