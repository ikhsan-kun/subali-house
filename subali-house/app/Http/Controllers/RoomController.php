<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class RoomController extends Controller
{
    /**
     * Display all rooms (Frontend)
     */
    public function index(Request $request)
    {
        $query = Room::query();

        // Filter by floor
        if ($request->has('floor') && $request->floor) {
            $query->where('floor', $request->floor);
        }

        // Filter by price
        if ($request->has('min_price') && $request->min_price) {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->has('max_price') && $request->max_price) {
            $query->where('price', '<=', $request->max_price);
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $query->where('room_number', 'like', '%' . $request->search . '%');
        }

        $rooms = $query->orderBy('floor')->orderBy('room_number')->paginate(12);
        $floors = Room::distinct()->pluck('floor')->sort()->values();

        return view('frontend.rooms', compact('rooms', 'floors'));
    }

    /**
     * Display room detail (Frontend)
     */
    public function show(Room $room)
    {
        $room->load('currentTenant');
        return view('frontend.room-detail', compact('room'));
    }

    /**
     * Check room availability (API)
     */
    public function checkAvailability(Request $request, Room $room)
    {
        $startDate = $request->start_date ?? now()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->addMonth()->format('Y-m-d');

        // Check if room has active booking in date range
        $hasConflict = Booking::where('room_id', $room->id)
            ->where('payment_status', 'paid')
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereBetween('start_date', [$startDate, $endDate])
                    ->orWhereBetween('end_date', [$startDate, $endDate])
                    ->orWhere(function ($q) use ($startDate, $endDate) {
                        $q->where('start_date', '<=', $startDate)
                            ->where(function ($sub) use ($endDate) {
                                $sub->whereNull('end_date')
                                    ->orWhere('end_date', '>=', $endDate);
                            });
                    });
            })
            ->exists();

        return response()->json([
            'success' => true,
            'available' => !$hasConflict && $room->isAvailable(),
            'room' => [
                'id' => $room->id,
                'room_number' => $room->room_number,
                'floor' => $room->floor,
                'price' => $room->price,
                'status' => $room->status,
            ],
        ]);
    }

    // ==================== ADMIN METHODS ====================

    /**
     * Display room list (Admin)
     */
    public function adminIndex(Request $request)
    {
        $query = Room::query();

        // Filter by floor
        if ($request->has('floor') && $request->floor) {
            $query->where('floor', $request->floor);
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $query->where('room_number', 'like', '%' . $request->search . '%');
        }

        $rooms = $query->orderBy('floor')->orderBy('room_number')->paginate(15);

        // Calculate statistics
        $stats = [
            'total' => Room::count(),
            'available' => Room::where('status', 'available')->count(),
            'booked' => Room::where('status', 'booked')->count(),
            'occupied' => Room::where('status', 'occupied')->count(),
            'maintenance' => Room::where('status', 'maintenance')->count(),
        ];

        return view('admin.rooms.index', compact('rooms', 'stats'));
    }

    /**
     * Display room create form (Admin)
     */
    public function create()
    {
        $floors = Room::distinct()->pluck('floor')->sort()->values();
        $maxFloor = $floors->isEmpty() ? 1 : $floors->max() + 1;

        return view('admin.rooms.create', compact('maxFloor'));
    }

    /**
     * Store new room (Admin)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_number' => 'required|string|max:10|unique:rooms,room_number',
            'floor' => 'required|integer|min:1|max:20',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:1000',
            'status' => 'required|in:available,maintenance',
        ]);

        try {
            Room::create($validated);

            return redirect()->route('admin.rooms.index')
                ->with('success', 'Kamar berhasil ditambahkan.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display room edit form (Admin)
     */
    public function edit(Room $room)
    {
        return view('admin.rooms.edit', compact('room'));
    }

    /**
     * Update room (Admin)
     */
    public function update(Request $request, Room $room)
    {
        $validated = $request->validate([
            'room_number' => 'required|string|max:10|unique:rooms,room_number,' . $room->id,
            'floor' => 'required|integer|min:1|max:20',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:1000',
            'status' => 'required|in:available,booked,occupied,maintenance',
        ]);

        try {
            // If changing status to available, check if there's active booking
            if ($room->status !== 'available' && $validated['status'] === 'available') {
                $activeBooking = Booking::where('room_id', $room->id)
                    ->where('payment_status', 'paid')
                    ->where(function ($query) {
                        $query->whereNull('end_date')
                            ->orWhere('end_date', '>=', now());
                    })
                    ->exists();

                if ($activeBooking) {
                    return redirect()->back()
                        ->with('error', 'Tidak dapat mengubah status kamar karena masih ada penghuni aktif.')
                        ->withInput();
                }
            }

            $room->update($validated);

            return redirect()->route('admin.rooms.index')
                ->with('success', 'Kamar berhasil diperbarui.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Delete room (Admin)
     */
  public function destroy($id)
{
    DB::transaction(function () use ($id) {
        $room = \App\Models\Room::findOrFail($id);

        $bookings = Booking::where('room_id', $room->id)
            ->whereIn('payment_status', ['paid', 'success', 'settlement', 'pending'])
            ->get();

        foreach ($bookings as $booking) {
            $booking->update([
                'payment_status' => 'cancelled',
            ]);

            $tenant = Tenant::find($booking->tenant_id);

            if ($tenant) {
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

                $tenant->status = 'inactive';
                $tenant->save();
            }
        }

        $room->status = 'available';
        $room->save();
    });

    return redirect()->route('admin.tenants.index')
        ->with('success', 'Kamar berhasil dikosongkan. Kamar penghuni di dashboard sudah hilang dan kamar tersedia kembali.');
}

    /**
     * Toggle room status (Admin)
     */
    public function toggleStatus(Room $room)
    {
        try {
            $newStatus = $room->status === 'available' ? 'maintenance' : 'available';
            $room->update(['status' => $newStatus]);

            return redirect()->back()
                ->with('success', 'Status kamar berhasil diubah.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    // ==================== API METHODS ====================

    /**
     * Get all rooms (API)
     */
    public function apiIndex(Request $request)
    {
        $query = Room::query();

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('floor')) {
            $query->where('floor', $request->floor);
        }

        $rooms = $query->orderBy('floor')->orderBy('room_number')->get();

        return response()->json([
            'success' => true,
            'data' => $rooms,
        ]);
    }

    /**
     * Get room detail (API)
     */
    public function apiShow(Room $room)
    {
        $room->load('currentTenant');

        return response()->json([
            'success' => true,
            'data' => $room,
        ]);
    }

    /**
     * Bulk create rooms (Admin)
     */
    public function bulkCreate(Request $request)
    {
        $validated = $request->validate([
            'floor' => 'required|integer|min:1|max:20',
            'room_count' => 'required|integer|min:1|max:50',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:1000',
        ]);

        try {
            DB::beginTransaction();

            $createdRooms = [];
            for ($i = 1; $i <= $validated['room_count']; $i++) {
                $roomNumber = $validated['floor'] . str_pad($i, 2, '0', STR_PAD_LEFT);

                // Check if room number already exists
                $exists = Room::where('room_number', $roomNumber)->exists();
                if ($exists) {
                    continue;
                }

                $room = Room::create([
                    'room_number' => $roomNumber,
                    'floor' => $validated['floor'],
                    'price' => $validated['price'],
                    'description' => $validated['description'],
                    'status' => 'available',
                ]);

                $createdRooms[] = $room;
            }

            DB::commit();

            $count = count($createdRooms);
            return redirect()->route('admin.rooms.index')
                ->with('success', "{$count} kamar berhasil ditambahkan.");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }
}