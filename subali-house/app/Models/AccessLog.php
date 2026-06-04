<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'access_type',
        'access_method',
        'rfid_code',
        'access_status',
        'door_status',
        'ip_address',
        'notes',
    ];

    const UPDATED_AT = null;

    /**
     * Access Type Constants
     */
    const TYPE_ENTRY = 'entry';
    const TYPE_EXIT = 'exit';

    /**
     * Access Method Constants
     */
    const METHOD_FACE = 'face';
    const METHOD_RFID = 'rfid';
    const METHOD_MANUAL = 'manual';
    const METHOD_BOTH = 'both';

    /**
     * Access Status Constants
     */
    const STATUS_SUCCESS = 'success';
    const STATUS_DENIED = 'denied';
    const STATUS_FAILED = 'failed';

    /**
     * Door Status Constants
     */
    const DOOR_LOCKED = 'locked';
    const DOOR_UNLOCKED = 'unlocked';

    /**
     * Get the tenant for this access log
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}