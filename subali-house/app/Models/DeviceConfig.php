<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_name',
        'device_type',
        'ip_address',
        'port',
        'mac_address',
        'status',
        'last_online',
        'settings',
    ];

    protected $casts = [
        'last_online' => 'datetime',
        'settings' => 'array',
    ];

    /**
     * Device Type Constants
     */
    const TYPE_DOOR_CONTROLLER = 'door_controller';
    const TYPE_CAMERA = 'camera';
    const TYPE_RFID_READER = 'rfid_reader';
    const TYPE_SENSOR = 'sensor';

    /**
     * Status Constants
     */
    const STATUS_ONLINE = 'online';
    const STATUS_OFFLINE = 'offline';
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';

    /**
     * Check if device is online
     */
    public function isOnline(): bool
    {
        if (!$this->last_online) {
            return false;
        }
        return $this->last_online->diffInMinutes(now()) < 5;
    }

    /**
     * Send command to device
     */
    public function sendCommand(string $command): bool
    {
        // Implementation for sending command to IoT device
        // This would typically use HTTP request or socket connection
        try {
            $client = new \GuzzleHttp\Client();
            $response = $client->post("http://{$this->ip_address}:{$this->port}/command", [
                'json' => ['command' => $command],
                'timeout' => 5,
            ]);
            return $response->getStatusCode() === 200;
        } catch (\Exception $e) {
            \Log::error("Failed to send command to device {$this->device_name}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Unlock door — mengirim POST ke /unlock di perangkat IoT
     */
    public function unlockDoor(int $duration = 5): bool
    {
        try {
            $client   = new \GuzzleHttp\Client();
            $response = $client->post("http://{$this->ip_address}:{$this->port}/unlock", [
                'json'    => ['duration' => $duration],
                'timeout' => 5,
            ]);

            if ($response->getStatusCode() === 200) {
                // Simpan durasi ke settings
                $settings                    = $this->settings ?? [];
                $settings['unlock_duration'] = $duration;
                $this->settings              = $settings;
                $this->save();
                \Log::info("Door unlocked via DeviceConfig for device: {$this->device_name}");
                return true;
            }

            return false;
        } catch (\Exception $e) {
            \Log::error("DeviceConfig unlockDoor gagal untuk {$this->device_name}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Lock door — mengirim POST ke /lock di perangkat IoT
     */
    public function lockDoor(): bool
    {
        try {
            $client   = new \GuzzleHttp\Client();
            $response = $client->post("http://{$this->ip_address}:{$this->port}/lock", [
                'timeout' => 5,
            ]);

            \Log::info("Door locked via DeviceConfig for device: {$this->device_name}");
            return $response->getStatusCode() === 200;
        } catch (\Exception $e) {
            \Log::error("DeviceConfig lockDoor gagal untuk {$this->device_name}: " . $e->getMessage());
            return false;
        }
    }
}