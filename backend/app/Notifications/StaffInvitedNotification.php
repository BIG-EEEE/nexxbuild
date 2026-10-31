<?php

namespace App\Notifications;

use App\Models\SiteSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The staff-side twin of ClientInvitedNotification (M0 §E) — same
 * on-demand, no-Notifiable-model pattern, since the invitee has no User
 * account yet and the raw token only ever exists for this response cycle.
 */
class StaffInvitedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $rawToken, private readonly string $role) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $brand = SiteSetting::current()->brand_name;
        $url = route('invitations.accept', $this->rawToken);

        return (new MailMessage)
            ->subject("You're invited to join {$brand}")
            ->greeting('Hello,')
            ->line("You've been invited to join the {$brand} team as {$this->role}.")
            ->action('Set up your account', $url)
            ->line('This invitation link expires in 72 hours.')
            ->line("If you weren't expecting this, you can safely ignore this email.");
    }
}
