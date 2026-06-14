<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\Booking;
use App\Models\DeviceConfig;
use App\Models\Room;
use App\Services\AccessControlService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IoTController extends Controller
{
    protected AccessControlService $accessControl;

    public function __construct(AccessControlService $accessControl)
    {
        $this->accessControl = $accessControl;
    }

    /**
     * Get device status
     */
    public function status(Request $request)
    {
        return response()->json([
            'success' => true,
            'status' => 'online',
            'timestamp' => now()->toIso8601String(),
            'device_id' => $request->device_id ?? 'esp32-door-001',
        ]);
    }

    /**
     * Verify access request from ESP32
     */
    public function verifyAccess(Request $request)
    {
        try {
            $rfidCode = $request->rfid_code;
            $accessMethod = $request->access_method ?? 'rfid';
            $deviceId = $request->device_id ?? 'esp32-door-001';

            Log::info("Access verification request - RFID: {$rfidCode}, Method: {$accessMethod}");

            if (empty($rfidCode)) {
                return response()->json([
                    'success' => false,
                    'access_granted' => false,
                    'message' => 'RFID code is required',
                    'tenant_name' => null,
                ], 400);
            }

            $result = $this->accessControl->verifyByRfid($rfidCode);

            return response()->json([
                'success' => $result['success'] ?? false,
                'access_granted' => $result['access_granted'] ?? false,
                'message' => $result['message'] ?? '',
                'tenant_name' => isset($result['tenant']) ? $result['tenant']->name : null,
                'room_number' => (isset($result['tenant']) && $result['tenant']->room) ? $result['tenant']->room->room_number : null,
            ]);

        } catch (\Exception $e) {
            Log::error("Access verification error: " . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'access_granted' => false,
                'message' => 'Terjadi kesalahan sistem',
            ], 500);
        }
    }

    /**
     * Unlock door command
     */
    public function unlock(Request $request)
    {
        try {
            Log::info("Door unlock command received");

            // Send unlock command to IoT device
            $device = DeviceConfig::where('device_type', DeviceConfig::TYPE_DOOR_CONTROLLER)
                ->where('status', DeviceConfig::STATUS_ACTIVE)
                ->first();

            if ($device) {
                $device->unlockDoor();
            }

            return response()->json([
                'success' => true,
                'message' => 'Door unlocked',
            ]);
        } catch (\Exception $e) {
            Log::error("Door unlock error: " . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to unlock door',
            ], 500);
        }
    }

    /**
     * Lock door command
     */
    public function lock(Request $request)
    {
        try {
            Log::info("Door lock command received");

            $device = DeviceConfig::where('device_type', DeviceConfig::TYPE_DOOR_CONTROLLER)
                ->where('status', DeviceConfig::STATUS_ACTIVE)
                ->first();

            if ($device) {
                $device->lockDoor();
            }

            return response()->json([
                'success' => true,
                'message' => 'Door locked',
            ]);
        } catch (\Exception $e) {
            Log::error("Door lock error: " . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to lock door',
            ], 500);
        }
    }

    /**
     * Heartbeat from ESP32
     */
    public function heartbeat(Request $request)
    {
        try {
            $deviceId = $request->device_id ?? 'esp32-door-001';

            // Auto-create or update DeviceConfig for the Door Controller
            $device = DeviceConfig::where('device_type', DeviceConfig::TYPE_DOOR_CONTROLLER)->first();
            if (!$device) {
                $device = DeviceConfig::create([
                    'device_name' => 'Main Door Controller',
                    'device_type' => DeviceConfig::TYPE_DOOR_CONTROLLER,
                    'ip_address'  => $request->ip(),
                    'port'        => 80,
                    'status'      => DeviceConfig::STATUS_ACTIVE,
                    'last_online' => now(),
                    'settings'    => ['unlock_duration' => 3000]
                ]);
            } else {
                $device->ip_address  = $request->ip();
                $device->status      = DeviceConfig::STATUS_ACTIVE;
                $device->last_online = now();
                $device->save();
            }

            return response()->json([
                'success' => true,
                'message' => 'Heartbeat received',
                'server_time' => now()->toIso8601String(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Log access from ESP32
     */
    public function logAccess(Request $request)
    {
        try {
            AccessLog::create([
                'rfid_code' => $request->rfid_code,
                'access_status' => $request->access_status ?? 'unknown',
                'access_method' => $request->access_method ?? 'rfid',
                'door_status' => $request->door_status ?? 'locked',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Access logged',
            ]);
        } catch (\Exception $e) {
            Log::error("Access log error: " . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Presence detection from ultrasonic sensor
     */
    public function presence(Request $request)
    {
        try {
            $detected = $request->detected ?? false;
            $distance = $request->distance ?? 0;

            if ($detected) {
                Log::info("Presence detected at distance: {$distance}cm");
            }

            return response()->json([
                'success' => true,
                'message' => $detected ? 'Presence acknowledged' : 'No presence',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get device configuration
     */
    public function getConfig(Request $request)
    {
        try {
            $device = DeviceConfig::where('device_type', DeviceConfig::TYPE_DOOR_CONTROLLER)
                ->where('status', DeviceConfig::STATUS_ACTIVE)
                ->first();

            if (!$device) {
                return response()->json([
                    'success' => false,
                    'message' => 'No device configured',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'config' => [
                    'device_id' => $device->id,
                    'device_name' => $device->device_name,
                    'door_unlock_duration' => $device->settings['unlock_duration'] ?? 3000,
                    'wifi_ssid' => config('wifi.ssid'),
                    'server_url' => config('app.url'),
                    'server_ip' => request()->getHost(),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check if a room has an active tenant (penghuni aktif).
     * Called by ESP32 when the solenoid manual button is pressed.
     *
     * Request body: { "room_number": "Kamar 1" | "Kamar 2" | "1" | "2" }
     * Response:     { "access_granted": bool, "room_number": string, "message": string }
     */
    public function checkRoom(Request $request)
    {
        try {
            $roomNumber = trim($request->input('room_number', ''));

            if (empty($roomNumber)) {
                return response()->json([
                    'access_granted' => false,
                    'message'        => 'room_number wajib diisi',
                ], 400);
            }

            // Normalise: "1" => "Kamar 1", "2" => "Kamar 2"
            if ($roomNumber === '1') {
                $roomNumber = 'Kamar 1';
            } elseif ($roomNumber === '2') {
                $roomNumber = 'Kamar 2';
            }

            Log::info("[IoT] checkRoom request for: {$roomNumber}");

            // Find the room by its room_number column
            $room = Room::where('room_number', $roomNumber)->first();

            if (!$room) {
                return response()->json([
                    'access_granted' => false,
                    'room_number'    => $roomNumber,
                    'message'        => 'Kamar tidak ditemukan',
                ]);
            }

            // Check for an active booking: payment_status paid/settled AND end_date not passed
            $activeBooking = Booking::where('room_id', $room->id)
                ->whereIn('payment_status', ['paid', 'success', 'settlement', 'capture'])
                ->where(function ($q) {
                    $q->whereNull('end_date')
                      ->orWhereDate('end_date', '>=', now());
                })
                ->latest('start_date')
                ->first();

            $hasActiveTenant = $activeBooking !== null;

            Log::info("[IoT] checkRoom {$roomNumber}: " . ($hasActiveTenant ? 'ADA penghuni' : 'KOSONG'));

            return response()->json([
                'access_granted' => $hasActiveTenant,
                'room_number'    => $roomNumber,
                'active'         => $hasActiveTenant,   // alias untuk kompatibilitas firmware
                'message'        => $hasActiveTenant
                    ? 'Kamar dihuni - akses diizinkan'
                    : 'Kamar kosong - akses ditolak',
            ]);

        } catch (\Exception $e) {
            Log::error('[IoT] checkRoom error: ' . $e->getMessage());

            return response()->json([
                'access_granted' => false,
                'message'        => 'Terjadi kesalahan sistem',
            ], 500);
        }
    }
}