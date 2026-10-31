<?php

namespace App\Notifications;

use App\Models\SiteSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The one piece the M1 invitation architecture was always missing (M8 §32)
 * — InvitationService::create() returns a raw token that must be emailed
 * immediately, since only its hash is ever persisted.
 */
class ClientInvitedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $rawToken) {}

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
            ->subject("You're invited to the {$brand} client portal")
            ->greeting('Hello,')
            ->line("You've been invited to {$brand}'s client portal, where you can track project progress, review deliverables, and stay in touch with the team.")
            ->action('Set up your account', $url)
            ->line('This invitation link expires in 72 hours.')
            ->line("If you weren't expecting this, you can safely ignore this email.");
    }
}
