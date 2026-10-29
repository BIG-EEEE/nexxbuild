<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin-facing delivery history (M12 §8) — recipient, subject, template,
 * related client, status, timestamp. Never the message body (nothing
 * sensitive is retained beyond what's needed to identify the send), and
 * status is only ever "sent" or "failed" — this app has no provider
 * webhook telling it a message was actually delivered/opened, so it
 * never claims that.
 */
class EmailLogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('manage-communications'), 403);

        $logs = EmailLog::query()
            ->with('client:id,name')
            ->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status))
            ->when($request->string('search')->toString(), fn ($q, $search) => $q->where(
                fn ($sub) => $sub->where('recipient_email', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
            ))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('Portal/Admin/Communications/EmailLog/Index', [
            'logs' => $logs,
            'filters' => $request->only(['status', 'search']),
        ]);
    }
}
