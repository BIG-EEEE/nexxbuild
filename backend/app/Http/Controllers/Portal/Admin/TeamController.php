<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTeamInviteRequest;
use App\Http\Requests\Admin\UpdateTeamMemberRoleRequest;
use App\Models\Invitation;
use App\Models\ProjectActivity;
use App\Models\User;
use App\Notifications\StaffInvitedNotification;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The staff-facing twin of ClientController's invite flow (M0 §E/§M) —
 * this was the real gap: an Admin had a UI to invite clients, but no way
 * to invite another staff member without dropping into tinker. Same
 * InvitationService, same Invitation model (client_id stays null), same
 * accept flow — nothing new invented, just a second entry point onto it.
 */
class TeamController extends Controller
{
    public function __construct(private readonly InvitationService $invitations) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Portal/Admin/Team/Index', [
            'staff' => User::query()
                ->whereNull('client_id')
                ->with('roles:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'is_active', 'created_at']),
            'pendingInvitations' => Invitation::query()
                ->whereNull('client_id')
                ->pending()
                ->with('inviter:id,name')
                ->latest()
                ->get(['id', 'email', 'role', 'invited_by', 'expires_at', 'created_at']),
            'authUserId' => $request->user()->id,
        ]);
    }

    public function show(User $member): Response
    {
        abort_if($member->client_id !== null, 404);

        return Inertia::render('Portal/Admin/Team/Show', [
            'member' => $member->only('id', 'name', 'email', 'is_active', 'created_at'),
            'role' => $member->roles()->value('name'),
            'assignedProjects' => $member->assignedProjects()
                ->withCount([
                    'requests as open_requests_count' => fn ($query) => $query->whereIn('status', ['open', 'in_progress', 'awaiting_client']),
                ])
                ->orderByDesc('updated_at')
                ->get(['projects.id', 'projects.name', 'projects.slug', 'projects.status', 'projects.updated_at']),
            'recentActivity' => ProjectActivity::query()
                ->where('causer_id', $member->id)
                ->with('project:id,name,slug')
                ->latest()
                ->limit(15)
                ->get(),
        ]);
    }

    public function invite(StoreTeamInviteRequest $request): RedirectResponse
    {
        $email = $request->validated('email');
        $role = $request->validated('role');

        [, $rawToken] = $this->invitations->create($email, $role, $request->user());

        Notification::route('mail', $email)->notify(new StaffInvitedNotification($rawToken, $role));

        return back()->with('success', "Invitation sent to {$email}.");
    }

    public function revoke(Invitation $invitation): RedirectResponse
    {
        abort_unless($invitation->client_id === null, 404);

        $this->invitations->revoke($invitation);

        return back()->with('success', 'Invitation revoked.');
    }

    public function updateRole(UpdateTeamMemberRoleRequest $request, User $member): RedirectResponse
    {
        abort_if($member->client_id !== null, 404);

        if ($member->hasRole('Super Admin') && $request->validated('role') !== 'Super Admin'
            && $this->isLastSuperAdmin($member)) {
            return back()->with('error', 'At least one Super Admin must remain.');
        }

        $member->syncRoles([$request->validated('role')]);

        return back()->with('success', "{$member->name}'s role updated.");
    }

    public function toggleActive(Request $request, User $member): RedirectResponse
    {
        abort_if($member->client_id !== null, 404);
        abort_if($member->is($request->user()), 403, 'You cannot deactivate your own account.');

        if ($member->is_active && $member->hasRole('Super Admin') && $this->isLastSuperAdmin($member)) {
            return back()->with('error', 'At least one active Super Admin must remain.');
        }

        $member->update(['is_active' => ! $member->is_active]);

        return back()->with(
            'success',
            $member->is_active ? "{$member->name} reactivated." : "{$member->name} deactivated."
        );
    }

    /**
     * True when $member is the only active Super Admin left — the safety
     * check both mutating actions above share, so a Super Admin can never
     * lock every Super Admin (including themselves) out of the platform.
     */
    private function isLastSuperAdmin(User $member): bool
    {
        return User::query()
            ->whereNull('client_id')
            ->where('is_active', true)
            ->where('id', '!=', $member->id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))
            ->doesntExist();
    }
}
