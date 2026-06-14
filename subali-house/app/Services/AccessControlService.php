<?php

namespace App\Services;

use App\Models\AccessLog;
use App\Models\Tenant;
use App\Models\DeviceConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AccessControlService
{
    private DeepFaceService $deepFaceService;
    private ?DeviceConfig $doorController = null;
    private bool $doorControllerLoaded = false;

    public function __construct(DeepFaceService $deepFaceService)
    {
        $this->deepFaceService = $deepFaceService;
    }

    /**
     * Load door controller device
     */
    private function loadDoorController(): void
    {
        if ($this->doorControllerLoaded) {
            return;
        }

        try {
            $this->doorController = DeviceConfig::where('device_type', DeviceConfig::TYPE_DOOR_CONTROLLER)
                ->where('status', '!=', DeviceConfig::STATUS_INACTIVE)
                ->first();
        } catch (\Exception $e) {
            Log::warning('Failed to load door controller: ' . $e->getMessage());
        }

        $this->doorControllerLoaded = true;
    }

    /**
     * Verify access by RFID
     */
    public function verifyByRfid(string $rfidCode): array
    {
        try {
            $formattedRfidCode = trim(chunk_split($rfidCode, 2, ' '));
            // Find tenant by RFID code
            $tenant = Tenant::where('rfid_code', $formattedRfidCode)
                ->whereIn('status', [Tenant::STATUS_ACTIVE, Tenant::STATUS_PENDING])
                ->first();

            // Log access attempt
            $accessLog = AccessLog::create([
                'tenant_id' => $tenant?->id,
                'access_type' => AccessLog::TYPE_ENTRY,
                'access_method' => AccessLog::METHOD_RFID,
                'rfid_code' => $rfidCode,
                'access_status' => $tenant ? AccessLog::STATUS_SUCCESS : AccessLog::STATUS_DENIED,
                'door_status' => AccessLog::DOOR_LOCKED,
                'notes' => $tenant ? null : 'Unregistered RFID card',
            ]);

            if (!$tenant) {
                return [
                    'success' => false,
                    'access_granted' => false,
                    'message' => 'RFID card not registered',
                    'log_id' => $accessLog->id,
                ];
            }

            // Check if tenant has valid payment
            if (!$tenant->hasValidPayment()) {
                $accessLog->update([
                    'access_status' => AccessLog::STATUS_DENIED,
                    'notes' => 'No valid payment - payment required',
                ]);

                return [
                    'success' => true,
                    'access_granted' => false,
                    'message' => 'Please complete your payment first',
                    'tenant' => $tenant,
                    'log_id' => $accessLog->id,
                ];
            }

            // Auto-activate pending tenant since they have a valid payment
            if ($tenant->status === Tenant::STATUS_PENDING) {
                $tenant->update(['status' => Tenant::STATUS_ACTIVE]);
            }

            // Grant access
            $this->unlockDoor();

            $accessLog->update([
                'access_status' => AccessLog::STATUS_SUCCESS,
                'door_status' => AccessLog::DOOR_UNLOCKED,
            ]);

            return [
                'success' => true,
                'access_granted' => true,
                'message' => 'Access granted - Welcome ' . $tenant->name,
                'tenant' => $tenant,
                'log_id' => $accessLog->id,
            ];
        } catch (\Exception $e) {
            Log::error('RFID verification error: ' . $e->getMessage());
            return [
                'success' => false,
                'access_granted' => false,
                'message' => 'Error processing RFID verification',
            ];
        }
    }

    /**
     * Verify access by Face
     */
    public function verifyByFace($imageFile, ?string $expectedEmail = null): array
    {
        try {
            // Find matching tenant by face
            $result = $this->deepFaceService->findMatchingTenant($imageFile);

            if (!$result['success']) {
                return [
                    'success' => false,
                    'access_granted' => false,
                    'message' => $result['message'],
                ];
            }

            // Log access attempt
            $accessLog = AccessLog::create([
                'tenant_id' => $result['found'] ? $result['tenant']->id : null,
                'access_type' => AccessLog::TYPE_ENTRY,
                'access_method' => AccessLog::METHOD_FACE,
                'access_status' => $result['found'] ? AccessLog::STATUS_SUCCESS : AccessLog::STATUS_DENIED,
                'door_status' => AccessLog::DOOR_LOCKED,
                'notes' => $result['found'] ? null : 'Face not recognized',
            ]);

            if (!$result['found']) {
                return [
                    'success' => true,
                    'access_granted' => false,
                    'message' => 'Face not recognized - Please register first',
                    'log_id' => $accessLog->id,
                ];
            }

            $tenant = $result['tenant'];

            // Check if tenant has valid payment
            if (!$tenant->hasValidPayment()) {
                $accessLog->update([
                    'access_status' => AccessLog::STATUS_DENIED,
                    'notes' => 'No valid payment - payment required',
                ]);

                return [
                    'success' => true,
                    'access_granted' => false,
                    'message' => 'Please complete your payment first',
                    'tenant' => $tenant,
                    'log_id' => $accessLog->id,
                ];
            }

            // Validasi: Wajib cocok dengan email user yang sedang login (jika expectedEmail dikirim)
            if ($expectedEmail && $tenant->email !== $expectedEmail) {
                $accessLog->update([
                    'access_status' => AccessLog::STATUS_DENIED,
                    'notes' => 'Wajah terdeteksi milik ' . $tenant->name . ' tetapi akun login adalah ' . $expectedEmail,
                ]);

                return [
                    'success' => true,
                    'access_granted' => false,
                    'message' => 'Wajah terdeteksi, tetapi tidak cocok dengan akun yang sedang login!',
                    'tenant' => $tenant,
                    'log_id' => $accessLog->id,
                ];
            }

            // Auto-activate pending tenant since they have a valid payment
            if ($tenant->status === Tenant::STATUS_PENDING) {
                $tenant->update(['status' => Tenant::STATUS_ACTIVE]);
            }

            // Grant access
            $this->unlockRoom($tenant->room?->room_number ?? '', $tenant->name);

            $accessLog->update([
                'access_status' => AccessLog::STATUS_SUCCESS,
                'door_status' => AccessLog::DOOR_UNLOCKED,
            ]);

            return [
                'success' => true,
                'access_granted' => true,
                'message' => 'Access granted - Welcome ' . $tenant->name,
                'tenant' => $tenant,
                'distance' => $result['distance'] ?? null,
                'log_id' => $accessLog->id,
            ];
        } catch (\Exception $e) {
            Log::error('Face verification error: ' . $e->getMessage());
            return [
                'success' => false,
                'access_granted' => false,
                'message' => 'Error processing face verification',
            ];
        }
    }

    /**
     * Verify access by combined RFID and Face
     */
    public function verifyByBoth(string $rfidCode, $imageFile): array
    {
        try {
            // First verify RFID
            $rfidResult = $this->verifyByRfid($rfidCode);

            if (!$rfidResult['success'] || !$rfidResult['access_granted']) {
                return $rfidResult;
            }

            // Then verify Face
            $faceResult = $this->verifyByFace($imageFile);

            // Update access log with both methods
            if (isset($rfidResult['log_id'])) {
                $accessLog = AccessLog::find($rfidResult['log_id']);
                if ($accessLog) {
                    $accessLog->update([
                        'access_method' => AccessLog::METHOD_BOTH,
                        'notes' => $faceResult['access_granted']
                            ? 'RFID and Face verified'
                            : 'RFID verified but Face not recognized',
                    ]);
                }
            }

            if (!$faceResult['access_granted']) {
                // Lock door if face doesn't match
                $this->lockDoor();

                return [
                    'success' => true,
                    'access_granted' => false,
                    'message' => 'RFID verified but face does not match - Access denied',
                    'tenant' => $rfidResult['tenant'],
                ];
            }

            return [
                'success' => true,
                'access_granted' => true,
                'message' => 'Access granted - RFID and Face verified',
                'tenant' => $faceResult['tenant'],
                'log_id' => $rfidResult['log_id'] ?? null,
            ];
        } catch (\Exception $e) {
            Log::error('Combined verification error: ' . $e->getMessage());
            return [
                'success' => false,
                'access_granted' => false,
                'message' => 'Error processing combined verification',
            ];
        }
    }

    /**
     * Unlock specific room door via GET /open on ESP32 Main.
     */
    public function unlockRoom(string $roomNumber, string $tenantName = ''): bool
    {
        $this->loadDoorController();
        if (!$this->doorController) {
            Log::warning('No door controller configured for unlockRoom');
            return false;
        }

        try {
            $response = Http::timeout(5)
                ->get("http://{$this->doorController->ip_address}:{$this->doorController->port}/open", [
                    'room' => $roomNumber,
                    'name' => $tenantName,
                ]);

            if ($response->successful()) {
                Log::info("Door for {$roomNumber} unlocked successfully via IoT: " . $response->body());
                return true;
            }

            Log::error("Failed to unlock door for {$roomNumber}: " . $response->status());
            return false;
        } catch (\Exception $e) {
            Log::error("Door unlockRoom error for {$roomNumber}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Unlock door via IoT device
     */
    public function unlockDoor(int $duration = 5): bool
    {
        $this->loadDoorController();
        if (!$this->doorController) {
            Log::warning('No door controller configured');
            return false;
        }

        try {
            $response = Http::timeout(5)
                ->post("http://{$this->doorController->ip_address}:{$this->doorController->port}/unlock", [
                    'duration' => $duration,
                ]);

            if ($response->successful()) {
                Log::info('Door unlocked successfully via IoT');
                return true;
            }

            Log::error('Failed to unlock door: ' . $response->status());
            return false;
        } catch (\Exception $e) {
            Log::error('Door unlock error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Lock door via IoT device
     */
    public function lockDoor(): bool
    {
        $this->loadDoorController();
        if (!$this->doorController) {
            Log::warning('No door controller configured');
            return false;
        }

        try {
            $response = Http::timeout(5)
                ->post("http://{$this->doorController->ip_address}:{$this->doorController->port}/lock");

            if ($response->successful()) {
                Log::info('Door locked successfully via IoT');
                return true;
            }

            Log::error('Failed to lock door: ' . $response->status());
            return false;
        } catch (\Exception $e) {
            Log::error('Door lock error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get door status
     */
    public function getDoorStatus(): array
    {
        $this->loadDoorController();
        if (!$this->doorController) {
            return [
                'success' => false,
                'message' => 'No door controller configured',
            ];
        }

        try {
            $response = Http::timeout(5)
                ->get("http://{$this->doorController->ip_address}:{$this->doorController->port}/status");

            if ($response->successful()) {
                return [
                    'success' => true,
                    'status' => $response->json('status'),
                    'online' => true,
                ];
            }

            return [
                'success' => false,
                'online' => false,
                'message' => 'Door controller offline',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'online' => false,
                'message' => 'Error getting door status: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Get access logs with filters
     */
    public function getAccessLogs(array $filters = [], int $perPage = 20): array
    {
        try {
            $query = AccessLog::with('tenant');

            if (isset($filters['tenant_id'])) {
                $query->where('tenant_id', $filters['tenant_id']);
            }

            if (isset($filters['access_method'])) {
                $query->where('access_method', $filters['access_method']);
            }

            if (isset($filters['access_status'])) {
                $query->where('access_status', $filters['access_status']);
            }

            if (isset($filters['date_from'])) {
                $query->whereDate('created_at', '>=', $filters['date_from']);
            }

            if (isset($filters['date_to'])) {
                $query->whereDate('created_at', '<=', $filters['date_to']);
            }

            $logs = $query->orderBy('created_at', 'desc')->paginate($perPage);

            return [
                'success' => true,
                'data' => $logs->items(),
                'pagination' => [
                    'current_page' => $logs->currentPage(),
                    'last_page' => $logs->lastPage(),
                    'per_page' => $logs->perPage(),
                    'total' => $logs->total(),
                ],
            ];
        } catch (\Exception $e) {
            Log::error('Get access logs error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error retrieving access logs',
            ];
        }
    }

    /**
     * Get access statistics
     */
    public function getAccessStatistics(?string $dateFrom = null, ?string $dateTo = null): array
    {
        try {
            $query = AccessLog::query();

            if ($dateFrom) {
                $query->whereDate('created_at', '>=', $dateFrom);
            }

            if ($dateTo) {
                $query->whereDate('created_at', '<=', $dateTo);
            }

            $totalAccess = $query->count();
            $successfulAccess = (clone $query)->where('access_status', AccessLog::STATUS_SUCCESS)->count();
            $deniedAccess = (clone $query)->where('access_status', AccessLog::STATUS_DENIED)->count();

            $byMethod = (clone $query)
                ->selectRaw('access_method, COUNT(*) as count')
                ->groupBy('access_method')
                ->pluck('count', 'access_method')
                ->toArray();

            $byDay = (clone $query)
                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->groupBy('date')
                ->orderBy('date', 'desc')
                ->limit(7)
                ->pluck('count', 'date')
                ->toArray();

            return [
                'success' => true,
                'statistics' => [
                    'total_access' => $totalAccess,
                    'successful_access' => $successfulAccess,
                    'denied_access' => $deniedAccess,
                    'success_rate' => $totalAccess > 0 ? round(($successfulAccess / $totalAccess) * 100, 2) : 0,
                    'by_method' => $byMethod,
                    'by_day' => $byDay,
                ],
            ];
        } catch (\Exception $e) {
            Log::error('Get access statistics error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error retrieving access statistics',
            ];
        }
    }

    /**
     * Register new RFID card for tenant
     */
    public function registerRfidCard(Tenant $tenant, string $rfidCode): array
    {
        try {
            // Check if RFID code is already registered
            $existingTenant = Tenant::where('rfid_code', $rfidCode)
                ->where('id', '!=', $tenant->id)
                ->first();

            if ($existingTenant) {
                return [
                    'success' => false,
                    'message' => 'RFID code already registered to another tenant',
                ];
            }

            $tenant->rfid_code = $rfidCode;
            $tenant->save();

            return [
                'success' => true,
                'message' => 'RFID card registered successfully',
            ];
        } catch (\Exception $e) {
            Log::error('RFID registration error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error registering RFID card',
            ];
        }
    }

    /**
     * Test door controller connection
     */
    public function testConnection(): array
    {
        $this->loadDoorController();
        if (!$this->doorController) {
            return [
                'success' => false,
                'message' => 'No door controller configured',
            ];
        }

        try {
            $response = Http::timeout(5)
                ->get("http://{$this->doorController->ip_address}:{$this->doorController->port}/ping");

            if ($response->successful()) {
                $this->doorController->last_online = now();
                $this->doorController->status = DeviceConfig::STATUS_ACTIVE;
                $this->doorController->save();

                return [
                    'success' => true,
                    'message' => 'Connection successful',
                    'device' => $this->doorController,
                ];
            }

            return [
                'success' => false,
                'message' => 'Device not responding',
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection failed: ' . $e->getMessage(),
            ];
        }
    }
}