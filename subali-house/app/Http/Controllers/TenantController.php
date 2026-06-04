<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\Booking;
use App\Models\AccessLog;
use App\Services\AccessControlService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class TenantController extends Controller
{
    protected AccessControlService $accessControl;

    public function __construct(AccessControlService $accessControl)
    {
        $this->accessControl = $accessControl;
    }

    /**
     * Display user profile
     */
    public function profile()
    {
        $user = Auth::user();
        $tenant = Tenant::where('email', $user->email)->first();

        if (!$tenant) {
            return redirect()->route('home')
                ->with('error', 'Data penghuni tidak ditemukan.');
        }

        $tenant->load('room', 'bookings');

        // Get current booking
        $currentBooking = $tenant->currentBooking;

        // Get recent access logs
        $recentAccess = AccessLog::where('tenant_id', $tenant->id)
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('frontend.profile.index', compact(
            'tenant',
            'currentBooking',
            'recentAccess'
        ));
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $tenant = Tenant::where('email', $user->email)->first();

        if (!$tenant) {
            return redirect()->back()
                ->with('error', 'Data penghuni tidak ditemukan.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
        ]);

        try {
            $tenant->update($validated);

            // Also update user email if changed
            if ($request->has('email') && $request->email !== $user->email) {
                $request->validate(['email' => 'required|email|unique:users,email,' . $user->id]);
                $user->update(['email' => $request->email]);
            }

            return redirect()->back()
                ->with('success', 'Profil berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Update profile photo
     */
    public function updatePhoto(Request $request)
    {
        $user = Auth::user();
        $tenant = Tenant::where('email', $user->email)->first();

        if (!$tenant) {
            return redirect()->back()
                ->with('error', 'Data penghuni tidak ditemukan.');
        }

        $validated = $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        try {
            // Delete old photo
            if ($tenant->photo && Storage::disk('public')->exists($tenant->photo)) {
                Storage::disk('public')->delete($tenant->photo);
            }

            // Store new photo
            $path = $request->file('photo')->store('photos', 'public');
            $tenant->update(['photo' => $path]);

            return redirect()->back()
                ->with('success', 'Foto profil berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Update RFID code
     */
    public function updateRfid(Request $request)
    {
        $user = Auth::user();
        $tenant = Tenant::where('email', $user->email)->first();

        if (!$tenant) {
            return redirect()->back()
                ->with('error', 'Data penghuni tidak ditemukan.');
        }

        $validated = $request->validate([
            'rfid_code' => 'required|string|max:50',
        ]);

        try {
            // Check if RFID already registered to another tenant
            $existingTenant = Tenant::where('rfid_code', $validated['rfid_code'])
                ->where('id', '!=', $tenant->id)
                ->first();

            if ($existingTenant) {
                return redirect()->back()
                    ->with('error', 'Kode RFID sudah terdaftar ke penghuni lain.');
            }

            $tenant->update(['rfid_code' => $validated['rfid_code']]);

            return redirect()->back()
                ->with('success', 'Kode RFID berhasil didaftarkan.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Update user password
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'current_password'      => 'required|string',
            'password'              => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->back()
                ->with('error', 'Password lama tidak sesuai.')
                ->withInput();
        }

        try {
            $user->update([
                'password' => Hash::make($request->password),
            ]);

            return redirect()->back()
                ->with('success', 'Password berhasil diubah.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    // ==================== ADMIN METHODS ====================

    /**
     * Display tenant list (Admin)
     */
    public function index(Request $request)
    {
        // Auto-repair: sync tenants whose booking is paid but tenant.status is still pending
        $this->autoSyncTenantStatus();

        $query = Tenant::with(['room', 'bookings']);

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filter by floor (via room)
        if ($request->has('floor') && $request->floor) {
            $query->whereHas('room', function ($q) use ($request) {
                $q->where('floor', $request->floor);
            });
        }

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%')
                    ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        $tenants = $query->orderBy('name')->paginate(15);

        // Statistics (recounted after sync)
        $stats = [
            'total'    => Tenant::count(),
            'active'   => Tenant::where('status', 'active')->count(),
            'pending'  => Tenant::where('status', 'pending')->count(),
            'inactive' => Tenant::where('status', 'inactive')->count(),
        ];

        return view('admin.tenants.index', compact('tenants', 'stats'));
    }

    /**
     * Auto-sync tenant status from booking/payment records.
     * Fixes stale 'pending' tenants after successful payments.
     */
    private function autoSyncTenantStatus(): void
    {
        try {
            // Find pending tenants who have paid bookings
            $pendingTenants = Tenant::where('status', 'pending')
                ->whereHas('bookings', function ($q) {
                    $q->whereIn('payment_status', ['paid', 'success', 'settlement', 'capture']);
                })
                ->with(['bookings' => function ($q) {
                    $q->whereIn('payment_status', ['paid', 'success', 'settlement', 'capture'])
                      ->latest();
                }])
                ->get();

            foreach ($pendingTenants as $tenant) {
                $booking = $tenant->bookings->first();
                if ($booking) {
                    $tenant->update([
                        'status'  => Tenant::STATUS_ACTIVE,
                        'room_id' => $booking->room_id,
                    ]);
                    if ($booking->room) {
                        $booking->room->update(['status' => 'occupied']);
                    }
                }
            }

            // Also check: pending tenants with successful payment records
            $pendingTenants2 = Tenant::where('status', 'pending')
                ->whereHas('bookings.payments', function ($q) {
                    $q->where('payment_status', 'success');
                })
                ->with(['bookings' => function ($q) {
                    $q->latest();
                }])
                ->get();

            foreach ($pendingTenants2 as $tenant) {
                $booking = $tenant->bookings->first();
                if ($booking) {
                    $tenant->update([
                        'status'  => Tenant::STATUS_ACTIVE,
                        'room_id' => $booking->room_id,
                    ]);
                    $booking->update(['payment_status' => 'paid', 'payment_date' => now()]);
                    if ($booking->room) {
                        $booking->room->update(['status' => 'occupied']);
                    }
                }
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('autoSyncTenantStatus failed: ' . $e->getMessage());
        }
    }

    /**
     * Display tenant detail (Admin)
     */
    public function show(Tenant $tenant)
    {
        $tenant->load('room', 'bookings.payments', 'accessLogs');

        // Calculate statistics
        $bookingStats = [
            'total' => $tenant->bookings->count(),
            'paid' => $tenant->bookings->where('payment_status', 'paid')->count(),
            'pending' => $tenant->bookings->where('payment_status', 'pending')->count(),
        ];

        $accessStats = [
            'total' => $tenant->accessLogs->count(),
            'success' => $tenant->accessLogs->where('access_status', 'success')->count(),
            'denied' => $tenant->accessLogs->where('access_status', 'denied')->count(),
        ];

        return view('admin.tenants.show', compact(
            'tenant',
            'bookingStats',
            'accessStats'
        ));
    }

    /**
     * Display tenant create form (Admin)
     */
    public function create()
    {
        return view('admin.tenants.create');
    }

    /**
     * Store new tenant (Admin)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:tenants,email',
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
            'room_id' => 'nullable|exists:rooms,id',
            'status' => 'required|in:active,pending,inactive,blacklisted',
        ]);

        try {
            $validated['registration_date'] = now();
            Tenant::create($validated);

            return redirect()->route('admin.tenants.index')
                ->with('success', 'Penghuni berhasil ditambahkan.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display tenant edit form (Admin)
     */
    public function edit(Tenant $tenant)
    {
        return view('admin.tenants.edit', compact('tenant'));
    }

    /**
     * Update tenant (Admin)
     */
    public function update(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:tenants,email,' . $tenant->id,
            'phone' => 'required|string|max:20',
            'address' => 'nullable|string|max:500',
            'room_id' => 'nullable|exists:rooms,id',
            'status' => 'required|in:active,pending,inactive,blacklisted',
        ]);

        try {
            $tenant->update($validated);

            return redirect()->route('admin.tenants.index')
                ->with('success', 'Data penghuni berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Delete tenant (Admin)
     */
    public function destroy($id)
{
    DB::transaction(function () use ($id) {
        $tenant = \App\Models\Tenant::findOrFail($id);
        $oldEmail = $tenant->email;

        User::where('email', $oldEmail)->delete();

        $bookings = Booking::where('tenant_id', $tenant->id)->get();

        foreach ($bookings as $booking) {
            if ($booking->room_id) {
                Room::where('id', $booking->room_id)->update([
                    'status' => 'available',
                ]);
            }

            $booking->update([
                'payment_status' => 'cancelled',
            ]);
        }

        $tenant->status = 'inactive';
        $tenant->email = 'deleted_' . $tenant->id . '_' . time() . '_' . $oldEmail;

        if (Schema::hasColumn('tenants', 'rfid_code')) {
            $tenant->rfid_code = null;
        }

        if (Schema::hasColumn('tenants', 'rfid_uid')) {
            $tenant->rfid_uid = null;
        }

        if (Schema::hasColumn('tenants', 'face_id')) {
            $tenant->face_id = null;
        }

        if (Schema::hasColumn('tenants', 'face_image')) {
            $tenant->face_image = null;
        }

        if (Schema::hasColumn('tenants', 'room_id')) {
            $tenant->room_id = null;
        }

        $tenant->save();
    });

    return redirect()->route('admin.tenants.index')
        ->with('success', 'Penghuni berhasil dihapus. Akun login, kartu, dan akses kamar sudah dinonaktifkan.');
}

    /**
     * Display tenant access logs (Admin)
     */
    public function accessLogs(Tenant $tenant, Request $request)
    {
        $logs = AccessLog::where('tenant_id', $tenant->id)
            ->orderBy('created_at', 'desc')
            ->paginate(25);

        return view('admin.tenants.access-logs', compact('tenant', 'logs'));
    }

    /**
     * Reset tenant RFID (Admin)
     */
    public function resetRfid(Tenant $tenant)
    {
        try {
            $tenant->update(['rfid_code' => null]);

            return redirect()->back()
                ->with('success', 'Kode RFID berhasil direset.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Reset tenant face data (Admin)
     */
    public function resetFace(Tenant $tenant)
    {
        try {
            // Delete photo
            if ($tenant->photo && Storage::disk('public')->exists($tenant->photo)) {
                Storage::disk('public')->delete($tenant->photo);
            }

            $tenant->update([
                'face_encoding' => null,
                'photo' => null,
            ]);

            return redirect()->back()
                ->with('success', 'Data wajah berhasil direset.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Toggle tenant status (Admin)
     */
    public function toggleStatus(Tenant $tenant)
    {
        try {
            $newStatus = $tenant->status === 'active' ? 'inactive' : 'active';
            $tenant->update(['status' => $newStatus]);

            return redirect()->back()
                ->with('success', 'Status penghuni berhasil diubah.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Register RFID for tenant (Admin)
     */
    public function registerRfid(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'rfid_code' => 'required|string|max:50',
        ]);

        try {
            // Check if RFID already registered
            $existingTenant = Tenant::where('rfid_code', $validated['rfid_code'])
                ->where('id', '!=', $tenant->id)
                ->first();

            if ($existingTenant) {
                return redirect()->back()
                    ->with('error', 'Kode RFID sudah terdaftar ke penghuni lain.');
            }

            $tenant->update(['rfid_code' => $validated['rfid_code']]);

            return redirect()->back()
                ->with('success', 'Kode RFID berhasil didaftarkan.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Assign room to tenant (Admin)
     */
    public function assignRoom(Request $request, Tenant $tenant)
    {
        $validated = $request->validate([
            'room_id' => 'required|exists:rooms,id',
        ]);

        try {
            $room = \App\Models\Room::findOrFail($validated['room_id']);

            // Check if room is available
            if (!$room->isAvailable()) {
                return redirect()->back()
                    ->with('error', 'Kamar tidak tersedia.');
            }

            $tenant->update(['room_id' => $room->id]);

            return redirect()->back()
                ->with('success', 'Kamar berhasil ditetapkan.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Export tenants to Excel (Admin)
     */
    public function export(Request $request)
    {
        $query = Tenant::with('room');

        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        $tenants = $query->orderBy('name')->get();

        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\TenantExport($tenants),
            'tenants_' . date('Ymd_His') . '.xlsx'
        );
    }
}