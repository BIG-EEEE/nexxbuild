<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * The purchase record itself — `user_id`/`client_id` are both nullable so
 * a guest checkout still produces a stable, addressable order (M11 §22),
 * with no second customer model: the buyer is whichever of
 * User/Client already applies, or neither.
 */
#[Fillable([
    'order_number', 'user_id', 'client_id', 'customer_name', 'customer_email', 'customer_phone',
    'currency', 'subtotal', 'discount_total', 'total', 'status', 'payment_status',
    'payment_provider', 'payment_reference', 'notes',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * A short, unambiguous reference a customer can quote back to KMD —
     * not sequential/guessable, so one order number never hints at how
     * many orders exist or lets someone probe nearby numbers.
     */
    public static function generateOrderNumber(): string
    {
        do {
            $candidate = 'KMD-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (self::query()->where('order_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * Whether the given user/client may view this order — server-side
     * ownership, never trust a matching URL alone (M11 §22/§29). Named
     * `ownedBy` rather than `belongsTo` to avoid colliding with Eloquent's
     * own relation-builder method of that name.
     */
    public function ownedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->user_id === $user->id
            || ($user->client_id !== null && $this->client_id === $user->client_id);
    }
}
