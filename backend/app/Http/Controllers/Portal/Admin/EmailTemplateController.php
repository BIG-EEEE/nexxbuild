<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateEmailTemplateRequest;
use App\Models\EmailTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Structurally controlled email content (M12 §7) — subject/intro/button
 * label/footer/active only. A row is created on first save for a given
 * key; until then the platform's hardcoded default copy is what actually
 * sends, so an empty template list is a legitimate, honest state.
 */
class EmailTemplateController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('manage-communications'), 403);

        $existing = EmailTemplate::query()->get()->keyBy('key');

        $templates = collect(EmailTemplate::TOKENS)->map(function (array $tokens, string $key) use ($existing) {
            $template = $existing->get($key);

            return [
                'key' => $key,
                'subject' => $template?->subject,
                'intro' => $template?->intro,
                'button_label' => $template?->button_label,
                'footer' => $template?->footer,
                'is_active' => $template !== null && $template->is_active,
                'customized' => $template !== null,
                'tokens' => $tokens,
            ];
        })->values();

        return Inertia::render('Portal/Admin/Communications/EmailTemplates/Index', [
            'templates' => $templates,
        ]);
    }

    public function update(UpdateEmailTemplateRequest $request, string $email_template): RedirectResponse
    {
        abort_unless(array_key_exists($email_template, EmailTemplate::TOKENS), 404);

        EmailTemplate::query()->updateOrCreate(
            ['key' => $email_template],
            $request->validated(),
        );

        return back()->with('success', 'Email template updated.');
    }
}
