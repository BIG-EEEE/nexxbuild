<?php

namespace App\Services\Communications;

use App\Models\Client;
use App\Models\EmailLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Called explicitly from the code that actually sends an email — the
 * order-confirmation listener, the test-email action, the client-invite
 * flow — rather than hooked onto a global mail event, so every row in
 * the log reflects a real, intentional send this application chose to
 * make (M12 §8). "Sent" means the transport call completed without
 * throwing, never "the recipient's inbox received it" — that level of
 * delivery confirmation isn't something this app can honestly claim
 * without provider-side webhook support.
 */
class EmailLogger
{
    public function logSent(
        string $templateKey,
        string $recipientEmail,
        string $subject,
        ?string $recipientName = null,
        ?Client $client = null,
        ?Model $related = null,
    ): EmailLog {
        return EmailLog::create([
            'template_key' => $templateKey,
            'recipient_email' => $recipientEmail,
            'recipient_name' => $recipientName,
            'subject' => $subject,
            'client_id' => $client?->id,
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    public function logFailed(
        string $templateKey,
        string $recipientEmail,
        string $subject,
        string $errorMessage,
        ?string $recipientName = null,
        ?Client $client = null,
        ?Model $related = null,
    ): EmailLog {
        return EmailLog::create([
            'template_key' => $templateKey,
            'recipient_email' => $recipientEmail,
            'recipient_name' => $recipientName,
            'subject' => $subject,
            'client_id' => $client?->id,
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
            'status' => 'failed',
            'error_message' => $errorMessage,
        ]);
    }
}
