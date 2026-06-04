<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * DeepFaceService
 *
 * Semua operasi face recognition dilakukan dengan mengirim HTTP request
 * ke Python Flask microservice (python/service.py) yang berjalan di localhost:5000.
 *
 * Pastikan Python service sudah berjalan:
 *   cd python && pip install flask deepface && python service.py
 */
class DeepFaceService
{
    private string $serviceUrl;
    private int    $timeout = 30;
    private float  $threshold = 0.4;

    public function __construct()
    {
        $this->serviceUrl = rtrim(env('DEEPFACE_SERVICE_URL', 'http://localhost:5000'), '/');
    }

    // =========================================================================
    // PUBLIC METHODS
    // =========================================================================

    /**
     * Cek apakah Python microservice sedang berjalan.
     */
    public function isServiceAvailable(): bool
    {
        try {
            $response = Http::timeout(5)->get("{$this->serviceUrl}/health");
            return $response->successful() && $response->json('status') === 'online';
        } catch (\Exception $e) {
            Log::warning('DeepFace service tidak tersedia: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Daftarkan wajah tenant. Foto disimpan ke storage, embedding diekstrak dari Python service.
     */
    public function registerFace(Tenant $tenant, $imageFile): array
    {
        try {
            if (!$imageFile || !$imageFile->isValid()) {
                return ['success' => false, 'message' => 'File gambar tidak valid.'];
            }

            // Simpan foto ke storage
            $path     = $imageFile->store('faces', 'public');
            $fullPath = Storage::disk('public')->path($path);

            // Kirim ke Python service untuk ekstrak embedding
            $b64 = base64_encode(file_get_contents($fullPath));

            $response = Http::timeout($this->timeout)
                ->post("{$this->serviceUrl}/represent", [
                    'image' => $b64,
                    'model' => 'VGG-Face',
                ]);

            if (!$response->successful() || !$response->json('success')) {
                Storage::disk('public')->delete($path);
                $msg = $response->json('message') ?? 'Tidak dapat mengekstrak fitur wajah.';
                Log::warning("DeepFace /represent gagal: {$msg}");
                return ['success' => false, 'message' => $msg];
            }

            $embedding = $response->json('embedding');

            if (empty($embedding)) {
                Storage::disk('public')->delete($path);
                return ['success' => false, 'message' => 'Wajah tidak terdeteksi dalam gambar.'];
            }

            // Hapus foto lama jika ada
            if ($tenant->photo && Storage::disk('public')->exists($tenant->photo)) {
                Storage::disk('public')->delete($tenant->photo);
            }

            // Simpan embedding dan path foto ke database
            $tenant->face_encoding = json_encode($embedding);
            $tenant->photo         = $path;
            $tenant->save();

            Log::info("Wajah berhasil didaftarkan untuk tenant: {$tenant->name}");

            return ['success' => true, 'message' => 'Wajah berhasil didaftarkan.', 'path' => $path];
        } catch (\Exception $e) {
            Log::error('DeepFace registerFace error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()];
        }
    }

    /**
     * Verifikasi wajah tenant tertentu dengan gambar baru.
     */
    public function verifyFace(Tenant $tenant, $imageFile): array
    {
        try {
            if (!$tenant->face_encoding || !$tenant->photo) {
                return ['success' => false, 'verified' => false, 'message' => 'Tenant belum mendaftarkan wajah.'];
            }

            $storedPhotoPath = Storage::disk('public')->path($tenant->photo);

            if (!file_exists($storedPhotoPath)) {
                return ['success' => false, 'verified' => false, 'message' => 'Foto wajah tersimpan tidak ditemukan.'];
            }

            // Simpan gambar baru sementara
            $tempPath     = $imageFile->store('temp', 'public');
            $tempFullPath = Storage::disk('public')->path($tempPath);

            $b64Stored = base64_encode(file_get_contents($storedPhotoPath));
            $b64New    = base64_encode(file_get_contents($tempFullPath));

            $response = Http::timeout($this->timeout)
                ->post("{$this->serviceUrl}/verify", [
                    'image1'          => $b64Stored,
                    'image2'          => $b64New,
                    'model'           => 'VGG-Face',
                    'distance_metric' => 'cosine',
                    'detector'        => 'opencv',
                ]);

            Storage::disk('public')->delete($tempPath);

            if (!$response->successful() || !$response->json('success')) {
                $msg = $response->json('message') ?? 'Gagal memverifikasi wajah.';
                return ['success' => false, 'verified' => false, 'message' => $msg];
            }

            $verified = (bool) $response->json('verified');
            $distance = $response->json('distance');

            return [
                'success'   => true,
                'verified'  => $verified,
                'distance'  => $distance,
                'threshold' => $response->json('threshold', $this->threshold),
                'message'   => $verified ? 'Wajah terverifikasi.' : 'Wajah tidak cocok.',
            ];
        } catch (\Exception $e) {
            Log::error('DeepFace verifyFace error: ' . $e->getMessage());
            return ['success' => false, 'verified' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()];
        }
    }

    /**
     * Temukan tenant yang cocok berdasarkan gambar wajah (scanning semua tenant aktif).
     */
    public function findMatchingTenant($imageFile): array
    {
        try {
            // Simpan gambar query sementara
            $tempPath     = $imageFile->store('temp', 'public');
            $tempFullPath = Storage::disk('public')->path($tempPath);
            $b64New       = base64_encode(file_get_contents($tempFullPath));

            // Ambil semua tenant aktif/pending yang sudah mendaftarkan wajah
            $tenants = Tenant::whereNotNull('face_encoding')
                ->whereNotNull('photo')
                ->whereIn('status', [Tenant::STATUS_ACTIVE, Tenant::STATUS_PENDING])
                ->get();

            if ($tenants->isEmpty()) {
                Storage::disk('public')->delete($tempPath);
                return ['success' => false, 'found' => false, 'message' => 'Belum ada wajah yang terdaftar.'];
            }

            $bestMatch    = null;
            $bestDistance = PHP_FLOAT_MAX;

            foreach ($tenants as $tenant) {
                $storedPath = Storage::disk('public')->path($tenant->photo);

                if (!file_exists($storedPath)) {
                    continue;
                }

                $b64Stored = base64_encode(file_get_contents($storedPath));

                try {
                    $response = Http::timeout($this->timeout)
                        ->post("{$this->serviceUrl}/verify", [
                            'image1'          => $b64Stored,
                            'image2'          => $b64New,
                            'model'           => 'VGG-Face',
                            'distance_metric' => 'cosine',
                            'detector'        => 'opencv',
                        ]);

                    if ($response->successful() && $response->json('success')) {
                        $verified = (bool) $response->json('verified');
                        $distance = (float) $response->json('distance', PHP_FLOAT_MAX);

                        if ($verified && $distance < $bestDistance) {
                            $bestDistance = $distance;
                            $bestMatch    = $tenant;
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning("Gagal membandingkan wajah untuk tenant {$tenant->name}: " . $e->getMessage());
                    continue;
                }
            }

            Storage::disk('public')->delete($tempPath);

            if ($bestMatch) {
                Log::info("Wajah cocok dengan tenant: {$bestMatch->name} (distance: {$bestDistance})");
                return [
                    'success'  => true,
                    'found'    => true,
                    'tenant'   => $bestMatch,
                    'distance' => $bestDistance,
                    'message'  => 'Tenant ditemukan.',
                ];
            }

            return ['success' => true, 'found' => false, 'message' => 'Wajah tidak dikenali.'];
        } catch (\Exception $e) {
            Log::error('DeepFace findMatchingTenant error: ' . $e->getMessage());
            return ['success' => false, 'found' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()];
        }
    }

    /**
     * Deteksi apakah ada wajah dalam gambar (menggunakan /detect endpoint).
     */
    public function detectFace($imageFile): array
    {
        try {
            $tempPath     = $imageFile->store('temp', 'public');
            $tempFullPath = Storage::disk('public')->path($tempPath);
            $b64          = base64_encode(file_get_contents($tempFullPath));

            $response = Http::timeout($this->timeout)
                ->post("{$this->serviceUrl}/detect", [
                    'image' => $b64,
                ]);

            Storage::disk('public')->delete($tempPath);

            if (!$response->successful()) {
                return ['success' => false, 'detected' => false, 'message' => 'Gagal menghubungi layanan deteksi wajah.'];
            }

            return [
                'success'    => $response->json('success'),
                'detected'   => (bool) $response->json('detected'),
                'face_count' => (int) $response->json('face_count', 0),
                'message'    => $response->json('detected') ? 'Wajah terdeteksi.' : 'Tidak ada wajah terdeteksi.',
            ];
        } catch (\Exception $e) {
            Log::error('DeepFace detectFace error: ' . $e->getMessage());
            return ['success' => false, 'detected' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()];
        }
    }

    // =========================================================================
    // GETTERS / SETTERS
    // =========================================================================

    public function getThreshold(): float
    {
        return $this->threshold;
    }

    public function setThreshold(float $threshold): void
    {
        $this->threshold = $threshold;
    }

    public function getServiceUrl(): string
    {
        return $this->serviceUrl;
    }
}