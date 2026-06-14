<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Services\DeepFaceService;
use App\Services\AccessControlService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class FaceController extends Controller
{
    protected DeepFaceService $deepFace;

    public function __construct(DeepFaceService $deepFace)
    {
        $this->deepFace = $deepFace;
    }

    /**
     * Resolve AccessControlService secara lazy (on-demand) agar tidak
     * menyebabkan DB query saat controller di-instantiate.
     */
    private function accessControl(): AccessControlService
    {
        return app(AccessControlService::class);
    }

    /**
     * Display face registration page
     */
    public function register()
    {
        $user = Auth::user();
        $tenant = Tenant::where('email', $user->email)->first();

        if (!$tenant) {
            return redirect()->route('home')
                ->with('error', 'Data penghuni tidak ditemukan.');
        }

        $hasRegisteredFace = !empty($tenant->face_encoding);
        $hasValidPayment   = $tenant->hasValidPayment();
        $deepfaceAvailable = $this->deepFace->isServiceAvailable();

        return view('frontend.face.register', compact(
            'tenant',
            'hasRegisteredFace',
            'hasValidPayment',
            'deepfaceAvailable'
        ));
    }

    /**
     * Store face data
     */
    public function storeFace(Request $request)
    {
        Log::info('storeFace dipanggil', ['user_id' => Auth::id()]);

        if (!$this->deepFace->isServiceAvailable()) {
            return redirect()->back()
                ->with('error', 'Layanan face recognition tidak tersedia saat ini. Pastikan Python service berjalan di python/service.py.');
        }

        $validated = $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        try {
            $user   = Auth::user();
            $tenant = Tenant::where('email', $user->email)->first();

            if (!$tenant) {
                return redirect()->back()
                    ->with('error', 'Data penghuni tidak ditemukan.');
            }

            // Cek pembayaran sebelum daftarkan wajah
            if (!$tenant->hasValidPayment()) {
                return redirect()->back()
                    ->with('error', 'Anda harus menyelesaikan pembayaran terlebih dahulu sebelum mendaftarkan wajah.');
            }

            Log::info('Mendaftarkan wajah untuk tenant', ['tenant_id' => $tenant->id]);

            // Daftarkan wajah via DeepFace
            $result = $this->deepFace->registerFace($tenant, $request->file('photo'));

            Log::info('Hasil registerFace', ['result' => $result]);

            if ($result['success']) {
                return redirect()->route('face.register')
                    ->with('success', 'Wajah berhasil terdaftar! Sekarang Anda bisa mengakses pintu dengan wajah.');
            }

            return redirect()->back()
                ->with('error', $result['message'] ?? 'Gagal mendaftarkan wajah. Coba gunakan foto yang lebih jelas.');

        } catch (\Exception $e) {
            Log::error('Face registration error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan saat mendaftarkan wajah: ' . $e->getMessage());
        }
    }

    /**
     * Verify face
     */
    public function verify(Request $request)
    {
        $validated = $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        try {
            $result = $this->accessControl()->verifyByFace($request->file('photo'));

            return response()->json($result);
        } catch (\Exception $e) {
            Log::error('Face verification error: ' . $e->getMessage());
            return response()->json([
                'success'  => false,
                'verified' => false,
                'message'  => 'Terjadi kesalahan saat verifikasi wajah.',
            ], 500);
        }
    }

    /**
     * Display face verification page
     */
    public function verifyPage()
    {
        $deepfaceAvailable = $this->deepFace->isServiceAvailable();
        return view('frontend.face.verify', compact('deepfaceAvailable'));
    }

    /**
     * Capture face from webcam (verifikasi via scan real-time)
     */
    public function capture(Request $request)
    {
        $validated = $request->validate([
            'image' => 'required|string',
        ]);

        try {
            // Decode base64 image
            $imageData = $request->image;
            if (preg_match('/^data:image\/(\w+);base64,/', $imageData)) {
                $imageData = substr($imageData, strpos($imageData, ',') + 1);
            }
            $imageData = base64_decode($imageData);

            if (!$imageData) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid image data',
                ], 400);
            }

            if (!$this->deepFace->isServiceAvailable()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Layanan face recognition tidak tersedia saat ini. Pastikan Python service berjalan.',
                ], 503);
            }

            // Simpan gambar sementara
            $tempFile = tempnam(sys_get_temp_dir(), 'face_') . '.jpg';
            file_put_contents($tempFile, $imageData);

            $uploadedFile = new \Illuminate\Http\UploadedFile(
                $tempFile,
                'capture.jpg',
                'image/jpeg',
                null,
                true
            );

            // Verifikasi wajah (dengan validasi email user saat ini)
            $result = $this->accessControl()->verifyByFace($uploadedFile, Auth::user()->email);

            @unlink($tempFile);

            return response()->json([
                'success'     => $result['success'] ?? false,
                'found'       => $result['access_granted'] ?? false,
                'tenant_name' => isset($result['tenant']) ? $result['tenant']->name : null,
                'room_number' => (isset($result['tenant']) && $result['tenant']->room) ? $result['tenant']->room->room_number : null,
                'message'     => $result['message'] ?? '',
            ]);
        } catch (\Exception $e) {
            Log::error('Face capture error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses wajah.',
            ], 500);
        }
    }

    // ==================== ADMIN METHODS ====================

    /**
     * Display all registered faces (Admin)
     */
    public function index(Request $request)
    {
        $query = Tenant::with('room');

        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        $tenants = $query->orderBy('name')->paginate(20);

        return view('admin.faces.index', compact('tenants'));
    }

    /**
     * Manage face for specific tenant (Admin)
     */
    public function manage(Tenant $tenant)
    {
        $tenant->load(['room', 'bookings']);
        $accessLogs = $tenant->accessLogs()
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        return view('admin.faces.manage', compact('tenant', 'accessLogs'));
    }

    /**
     * Retrain/Update face for tenant (Admin)
     */
    public function retrain(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        try {
            if ($tenant->photo && Storage::disk('public')->exists($tenant->photo)) {
                Storage::disk('public')->delete($tenant->photo);
            }

            $result = $this->deepFace->registerFace($tenant, $request->file('photo'));

            if ($result['success']) {
                Log::info("Face retrained for tenant: {$tenant->name}");
                return redirect()->back()->with('success', 'Wajah berhasil diperbarui!');
            }

            return redirect()->back()->with('error', $result['message']);
        } catch (\Exception $e) {
            Log::error('Face retrain error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Delete face for tenant (Admin)
     */
    public function destroyFace(Tenant $tenant)
    {
        try {
            if ($tenant->photo && Storage::disk('public')->exists($tenant->photo)) {
                Storage::disk('public')->delete($tenant->photo);
            }

            $tenant->update([
                'face_encoding' => null,
                'photo'         => null,
            ]);

            Log::info("Face deleted for tenant: {$tenant->name}");

            return redirect()->back()->with('success', 'Data wajah berhasil dihapus.');
        } catch (\Exception $e) {
            Log::error('Face delete error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Test face recognition (Admin)
     */
    public function testRecognition(Request $request)
    {
        $validated = $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        try {
            $result = $this->deepFace->findMatchingTenant($request->file('photo'));
            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Detect face in image (Admin)
     */
    public function detectFace(Request $request)
    {
        $validated = $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        try {
            $result = $this->deepFace->detectFace($request->file('photo'));
            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }
}
