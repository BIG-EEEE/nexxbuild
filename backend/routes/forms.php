<?php

use App\Http\Controllers\Public\FormSubmissionController;
use Illuminate\Support\Facades\Route;

// M17 — the one public submission endpoint every embedded Form Builder
// form posts to. Prefixed throttle bucket, same posture as contact-store.
// Required from both routes/public.php (non-headless) and routes/web.php's
// headless branch: NexxBuild's headless admin has no public marketing
// pages, but it still needs this one endpoint — the Next.js frontend's
// own contact form (and any other embedded form) posts here.
Route::post('/forms/{form:slug}/submit', [FormSubmissionController::class, 'store'])
    ->middleware('throttle:10,1,form-submit')
    ->name('forms.submit');
