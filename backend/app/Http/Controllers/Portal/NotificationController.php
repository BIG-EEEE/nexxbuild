<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The in-app notification foundation M8 §22 asks for — database
 * notifications via User's existing Notifiable trait, nothing bespoke.
 */
class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $notifications = $request->user()->notifications()->latest()->limit(30)->get();

        return Inertia::render('Portal/Notifications/Index', [
            'notifications' => $notifications->map(fn ($n) => [
                'id' => $n->id,
                'data' => $n->data,
                'read_at' => $n->read_at,
                'created_at' => $n->created_at,
            ]),
        ]);
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $record = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $record->markAsRead();

        $isClient = $request->user()->isClient();
        // Staff land on the operational workspace, not the manage-website
        // CMS editor — a Developer can reach the former via project
        // assignment alone, never the latter (M9 §4/§12).
        $projectLink = $isClient
            ? '/portal/projects/'.($record->data['project_slug'] ?? '')
            : '/portal/admin/projects/'.($record->data['project_slug'] ?? '');

        $link = match ($record->data['type'] ?? null) {
            'approval_requested', 'new_file', 'new_message', 'project_assigned' => $projectLink,
            'request_updated', 'new_request' => $isClient
                ? '/portal/requests/'.($record->data['request_id'] ?? '')
                : '/portal/admin/requests/'.($record->data['request_id'] ?? ''),
            'new_inquiry' => '/portal/admin/inquiries',
            'new_project_submission' => '/portal/admin/forms/'.($record->data['form_id'] ?? '').'/submissions/'.($record->data['submission_id'] ?? ''),
            default => '/portal/notifications',
        };

        return redirect($link);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back();
    }
}
