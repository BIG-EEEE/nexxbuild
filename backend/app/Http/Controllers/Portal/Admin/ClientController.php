<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InviteClientRequest;
use App\Http\Requests\Admin\StoreClientRequest;
use App\Http\Requests\Admin\UpdateClientRequest;
use App\Models\Client;
use App\Models\ContactSubmission;
use App\Models\EmailLog;
use App\Models\Order;
use App\Models\ProjectActivity;
use App\Models\ProjectRequest;
use App\Notifications\ClientInvitedNotification;
use App\Services\Crm\ClientTimelineService;
use App\Services\InvitationService;
use App\Support\Csv;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    public function __construct(private readonly InvitationService $invitations) {}

    public function index(): Response
    {
        $this->authorize('viewAny', Client::class);

        return Inertia::render('Portal/Admin/Clients/Index', [
            'clients' => Client::query()
                ->withCount('projects', 'users')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * The M9 §9 operational client view, extended in M12 with a CRM
     * aggregation layer — commerce history and communication history
     * over the same Order/EmailLog tables everything else already uses
     * (no second client-facing identity or record store), plus a
     * computed cross-domain timeline (M12 §5).
     */
    public function show(Client $client): Response
    {
        $this->authorize('view', $client);

        $orders = Order::query()
            ->where('client_id', $client->id)
            ->with('items:id,order_id,product_name,quantity')
            ->latest()
            ->get();

        return Inertia::render('Portal/Admin/Clients/Show', [
            'client' => $client,
            'users' => $client->users()->orderBy('name')->get(['id', 'name', 'email', 'client_id']),
            'projects' => $client->projects()
                ->with('assignments.user:id,name')
                ->withCount([
                    'requests as open_requests_count' => fn ($query) => $query->whereIn('status', ['open', 'in_progress', 'awaiting_client']),
                ])
                ->orderByDesc('updated_at')
                ->get(['id', 'name', 'slug', 'status', 'client_id', 'updated_at']),
            'pendingInvitations' => $client->invitations()
                ->pending()
                ->latest()
                ->get(['id', 'email', 'expires_at', 'created_at']),
            'outstandingRequests' => ProjectRequest::query()
                ->whereHas('project', fn ($query) => $query->where('client_id', $client->id))
                ->whereIn('status', ['open', 'in_progress', 'awaiting_client'])
                ->with('project:id,name,slug')
                ->latest()
                ->limit(5)
                ->get(),
            'recentActivity' => ProjectActivity::query()
                ->whereHas('project', fn ($query) => $query->where('client_id', $client->id))
                ->with(['project:id,name,slug', 'causer:id,name'])
                ->latest()
                ->limit(8)
                ->get(),
            'inquiries' => ContactSubmission::query()
                ->where('converted_client_id', $client->id)
                ->latest()
                ->get(),
            'orders' => $orders,
            'commerceSummary' => [
                'total_orders' => $orders->count(),
                'paid_orders' => $orders->where('payment_status', PaymentStatus::Paid)->count(),
                'pending_orders' => $orders->where('payment_status', PaymentStatus::Pending)->count(),
                // Grouped by currency (M11's checkout enforces one currency
                // per order, but different orders can still be in
                // different currencies) — summed as one number would
                // misrepresent the real figures.
                'spend_by_currency' => $orders->where('payment_status', PaymentStatus::Paid)
                    ->groupBy('currency')
                    ->map(fn ($group) => (float) $group->sum('total'))
                    ->all(),
            ],
            'emailLog' => EmailLog::query()
                ->where('client_id', $client->id)
                ->latest()
                ->limit(20)
                ->get(),
            'timeline' => (new ClientTimelineService)->build($client),
        ]);
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $client = Client::create($request->validated());

        return redirect()->route('portal.admin.clients.show', $client)->with('success', 'Client added.');
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        return back()->with('success', 'Client updated.');
    }

    /**
     * The invitee has no User account yet, so this is an on-demand
     * notification routed straight to an email address rather than a
     * Notifiable model — the raw token only ever exists in this response
     * cycle (M8 §32).
     */
    public function invite(InviteClientRequest $request, Client $client): RedirectResponse
    {
        $email = $request->validated('email');

        [, $rawToken] = $this->invitations->create($email, 'Client', $request->user(), $client->id);

        Notification::route('mail', $email)->notify(new ClientInvitedNotification($rawToken));

        return back()->with('success', "Invitation sent to {$email}.");
    }

    /**
     * Same `viewAny` gate as the client list this exports (M12 §3) — a
     * Developer or other restricted role can't reach this just because
     * the endpoint exists.
     */
    public function export(): StreamedResponse
    {
        $this->authorize('viewAny', Client::class);

        $clients = Client::query()->withCount('projects')->orderBy('name')->get();

        return Csv::download(
            'clients-'.now()->format('Y-m-d').'.csv',
            ['Name', 'Email', 'Phone', 'Projects', 'Created at'],
            $clients->map(fn (Client $client) => [
                $client->name,
                $client->email,
                $client->phone,
                $client->projects_count,
                $client->created_at->toDateTimeString(),
            ]),
        );
    }
}
