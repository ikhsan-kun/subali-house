<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasFactory;
    protected $fillable = [
        'tenant_id',
        'room_id',
        'booking_date',
        'start_date',
        'end_date',
        'duration_months',
        'total_amount',
        'payment_status',
        'payment_method',
        'status',
        'midtrans_order_id',
        'midtrans_payment_type',
        'midtrans_transaction_id',
        'payment_date',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'total_amount' => 'decimal:2',
        'payment_date' => 'datetime',
    ];

    /**
     * Payment Status Constants
     */
    const PAYMENT_PENDING = 'pending';
    const PAYMENT_PAID = 'paid';
    const PAYMENT_EXPIRED = 'expired';
    const PAYMENT_FAILED = 'failed';
    const PAYMENT_CANCELLED = 'cancelled';

    /**
     * Get the tenant for this booking
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Get the room for this booking
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Get payments for this booking
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Check if booking is paid
     */
    public function isPaid(): bool
    {
        return $this->payment_status === self::PAYMENT_PAID;
    }

    /**
     * Check if booking is expired
     */
    public function isExpired(): bool
    {
        if ($this->end_date) {
            return $this->end_date < now();
        }
        return false;
    }

    /**
     * Get remaining days
     */
    public function getRemainingDays(): int
    {
        if (!$this->end_date) {
            return PHP_INT_MAX;
        }
        return max(0, now()->diffInDays($this->end_date));
    }

    public function daysRemaining(): int
    {
        return $this->getRemainingDays();
    }

    /**
     * Scope: Active bookings (paid & not expired)
     */
    public function scopeActive($query)
    {
        return $query->whereIn('payment_status', ['paid', 'success', 'settlement', 'capture'])
            ->where(function ($q) {
                $q->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', now());
            });
    }
}
