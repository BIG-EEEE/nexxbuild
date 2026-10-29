<?php

namespace App\Models;

use App\Enums\InquiryStatus;
use Database\Factories\ContactSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * `handled_at`/`status`/`converted_client_id` are deliberately not
 * mass-assignable — they're admin state transitions (mark handled, move
 * through the pipeline, convert to client), same pattern as Invitation's
 * `accepted_at`/`revoked_at`, set explicitly via forceFill in the
 * controller rather than through input.
 */
#[Fillable(['name', 'email', 'company', 'service', 'pricing_plan_id', 'message', 'ip_address', 'user_agent'])]
class ContactSubmission extends Model
{
    /** @use HasFactory<ContactSubmissionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'handled_at' => 'datetime',
            'status' => InquiryStatus::class,
        ];
    }

    /**
     * @return BelongsTo<PricingPlan, $this>
     */
    public function pricingPlan(): BelongsTo
    {
        return $this->belongsTo(PricingPlan::class);
    }

    public function convertedClient(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'converted_client_id');
    }
}
