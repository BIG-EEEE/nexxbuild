<?php

namespace App\Services\Crm;

use App\Enums\PaymentStatus;
use App\Models\Client;
use App\Models\ContactSubmission;
use App\Models\EmailLog;
use App\Models\Order;
use App\Models\ProjectActivity;

/**
 * A computed, read-only merge of events already recorded across the
 * existing domain tables (M12 §5) — no new "activity" table, and nothing
 * reconstructed that didn't actually happen. Reuses ProjectActivity
 * directly for anything project-shaped (milestones, requests, files,
 * staff assignment) rather than inventing a second event log; adds the
 * handful of cross-domain events ProjectActivity was never meant to
 * cover (inquiry received, order placed/paid, email sent).
 */
class ClientTimelineService
{
    private const LIMIT = 40;

    /**
     * @return list<array{type: string, description: string, date: string}>
     */
    public function build(Client $client): array
    {
        $events = collect();

        $events->push([
            'type' => 'client_created',
            'description' => "{$client->name} added as a client",
            'date' => $client->created_at->toIso8601String(),
        ]);

        ContactSubmission::query()
            ->where('converted_client_id', $client->id)
            ->get(['id', 'name', 'created_at'])
            ->each(fn ($inquiry) => $events->push([
                'type' => 'inquiry_received',
                'description' => "Inquiry received from {$inquiry->name}",
                'date' => $inquiry->created_at->toIso8601String(),
            ]));

        $client->projects()->get(['id', 'name', 'created_at'])
            ->each(fn ($project) => $events->push([
                'type' => 'project_created',
                'description' => "Project \"{$project->name}\" created",
                'date' => $project->created_at->toIso8601String(),
            ]));

        ProjectActivity::query()
            ->whereHas('project', fn ($q) => $q->where('client_id', $client->id))
            ->latest()
            ->limit(self::LIMIT)
            ->get(['type', 'description', 'created_at'])
            ->each(fn ($activity) => $events->push([
                'type' => $activity->type,
                'description' => $activity->description,
                'date' => $activity->created_at->toIso8601String(),
            ]));

        Order::query()
            ->where('client_id', $client->id)
            ->get(['order_number', 'payment_status', 'created_at', 'updated_at'])
            ->each(function ($order) use ($events) {
                $events->push([
                    'type' => 'order_placed',
                    'description' => "Order {$order->order_number} placed",
                    'date' => $order->created_at->toIso8601String(),
                ]);

                if ($order->payment_status === PaymentStatus::Paid) {
                    $events->push([
                        'type' => 'order_paid',
                        'description' => "Order {$order->order_number} payment confirmed",
                        'date' => $order->updated_at->toIso8601String(),
                    ]);
                }
            });

        EmailLog::query()
            ->where('client_id', $client->id)
            ->latest()
            ->limit(self::LIMIT)
            ->get(['subject', 'status', 'created_at'])
            ->each(fn ($log) => $events->push([
                'type' => $log->status === 'failed' ? 'email_failed' : 'email_sent',
                'description' => $log->status === 'failed'
                    ? "Email failed to send: {$log->subject}"
                    : "Email sent: {$log->subject}",
                'date' => $log->created_at->toIso8601String(),
            ]));

        return $events
            ->sortByDesc('date')
            ->values()
            ->take(self::LIMIT)
            ->all();
    }
}
