<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'photo',
        'face_encoding',
        'rfid_code',
        'room_id',
        'registration_date',
        'status',
    ];

    protected $casts = [
        'registration_date' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($tenant) {
            if ($tenant->room_id) {
                if (empty($tenant->rfid_code)) {
                    $room = \App\Models\Room::find($tenant->room_id);
                    if ($room) {
                        $roomNumber = trim($room->room_number);
                        preg_match('/\d+/', $roomNumber, $matches);
                        $num = isset($matches[0]) ? (int)$matches[0] : null;

                        if ($num === 1 || $room->id == 1) {
                            $tenant->rfid_code = '95 0D 02 07';
                            if (\Illuminate\Support\Facades\Schema::hasColumn('tenants', 'access_card_number')) {
                                $tenant->access_card_number = 1;
                            }
                        } elseif ($num === 2 || $room->id == 2) {
                            $tenant->rfid_code = 'CC FB 45 03';
                            if (\Illuminate\Support\Facades\Schema::hasColumn('tenants', 'access_card_number')) {
                                $tenant->access_card_number = 2;
                            }
                        }
                    }
                }
            }
        });
    }

    /**
     * Tenant Status Constants
     */
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';
    const STATUS_PENDING = 'pending';
    const STATUS_BLACKLISTED = 'blacklisted';

    /**
     * Get the room that this tenant occupies
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Get bookings for this tenant
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Get access logs for this tenant
     */
    public function accessLogs(): HasMany
    {
        return $this->hasMany(AccessLog::class);
    }

    /**
     * Get the user account linked to this tenant.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'email', 'email');
    }

    /**
     * Get current active booking
     */
    public function currentBooking()
    {
        return $this->hasOne(Booking::class)
            ->whereIn('payment_status', ['paid', 'success', 'settlement', 'capture'])
            ->where('start_date', '<=', now())
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', now());
            });
    }

    /**
     * Check if tenant has valid payment
     */
    public function hasValidPayment(): bool
    {
        return $this->bookings()
            ->whereIn('payment_status', ['paid', 'success', 'settlement', 'capture'])
            ->where('start_date', '<=', now())
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>=', now());
            })
            ->exists();
    }

    /**
     * Get face encoding as array
     */
    public function getFaceEncodingArray(): ?array
    {
        if ($this->face_encoding) {
            return json_decode($this->face_encoding, true);
        }
        return null;
    }

    /**
     * Set face encoding from array
     */
    public function setFaceEncodingArray(array $encoding): void
    {
        $this->face_encoding = json_encode($encoding);
    }
}
