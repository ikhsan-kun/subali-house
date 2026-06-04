<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function index()
    {
        $bookings = Booking::with(['tenant', 'room'])->latest()->paginate(10);
        return view('admin.bookings.index', compact('bookings'));
    }

    public function create(Request $request)
    {
        $user = Auth::user();

        // Check if user already has an active booking
        $activeBooking = $this->getActiveBookingForUser($user);

        $rooms = Room::all()->sortBy(function ($room) {
            preg_match('/\d+/', $room->room_number, $match);
            return isset($match[0]) ? (int) $match[0] : 999;
        });

        $selectedRoom = $request->filled('room_id') ? Room::find($request->room_id) : null;

        return view('frontend.booking.create', compact('rooms', 'selectedRoom', 'activeBooking'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Cek apakah user sudah punya booking aktif (paid & belum expired)
        $activeBooking = $this->getActiveBookingForUser($user);
        if ($activeBooking) {
            return redirect()->route('booking.create')
                ->with('error', 'Anda sudah memiliki kamar aktif (Kamar ' . ($activeBooking->room->room_number ?? '-') . '). Anda hanya bisa memesan kamar baru setelah masa sewa kamar saat ini berakhir pada ' . ($activeBooking->end_date ? $activeBooking->end_date->format('d/m/Y') : '-') . '.');
        }

        $validated = $request->validate([
            'room_id'          => 'required|exists:rooms,id',
            'start_date'       => 'required|date',
            'duration_months'  => 'required|integer|min:1|max:12',
            'payment_method'   => 'required|in:qris,dana,shopeepay,gopay',
        ]);

        $booking = null;

        DB::transaction(function () use ($validated, $user, &$booking) {
            $room = Room::findOrFail($validated['room_id']);

            // Cek kamar masih ditempati
            $roomStillOccupied = Booking::where('room_id', $room->id)
                ->whereIn('payment_status', ['paid', 'success', 'settlement'])
                ->whereDate('start_date', '<=', now())
                ->where(function ($query) {
                    $query->whereNull('end_date')
                        ->orWhereDate('end_date', '>=', now());
                })
                ->exists();

            if ($roomStillOccupied) {
                throw ValidationException::withMessages([
                    'room_id' => 'Kamar ini sudah ditempati. Silakan pilih kamar lain.',
                ]);
            }

            // Double-check: cek lagi apakah user sudah punya booking aktif (race condition safety)
            $tenant = Tenant::where('email', Auth::user()->email)->first();
            if ($tenant) {
                $hasActive = Booking::where('tenant_id', $tenant->id)
                    ->whereIn('payment_status', ['paid', 'success', 'settlement', 'capture'])
                    ->where(function ($query) {
                        $query->whereNull('end_date')
                            ->orWhereDate('end_date', '>=', now());
                    })
                    ->exists();

                if ($hasActive) {
                    throw ValidationException::withMessages([
                        'room_id' => 'Anda sudah memiliki kamar aktif. Tidak bisa memesan kamar lain.',
                    ]);
                }
            }

            // Buat atau perbarui data tenant
            if (!$tenant) {
                $tenant = new Tenant();
                $tenant->name   = Auth::user()->name;
                $tenant->email  = Auth::user()->email;
                $tenant->phone  = Auth::user()->phone ?? '-';
                $tenant->status = 'pending';
                $tenant->save();
            } else {
                $tenant->name  = Auth::user()->name;
                $tenant->email = Auth::user()->email;
                $tenant->phone = $tenant->phone ?: (Auth::user()->phone ?? '-');
                $tenant->save();
            }

            $startDate   = Carbon::parse($validated['start_date']);
            $endDate     = $startDate->copy()->addMonthsNoOverflow((int) $validated['duration_months']);
            $price       = $room->price ?? 500000;
            $totalAmount = $price * (int) $validated['duration_months'];

            // Buat booking dengan status PENDING — belum bayar
            $booking = new Booking();
            $booking->tenant_id      = $tenant->id;
            $booking->room_id        = $room->id;
            $booking->booking_date   = now();
            $booking->start_date     = $startDate;
            $booking->end_date       = $endDate;
            $booking->duration_months = (int) $validated['duration_months'];
            $booking->total_amount   = $totalAmount;
            $booking->payment_method = $validated['payment_method'];
            $booking->payment_status = 'pending'; // ← Akan berubah setelah Midtrans konfirmasi
            $booking->status         = 'pending';
            $booking->save();
            // Room status TIDAK diubah dulu — baru berubah setelah pembayaran lunas
        });

        // Arahkan user ke halaman pembayaran Midtrans
        return redirect()->route('payment.show', ['booking' => $booking->id])
            ->with('info', 'Booking berhasil dibuat! Silakan selesaikan pembayaran untuk mengaktifkan kamar.');
    }

    public function success(Booking $booking)
    {
        $booking->load(['room', 'tenant']);

        if (!Auth::check()) {
            return redirect()->route('login');
        }

        return view('frontend.booking.success', compact('booking'));
    }

    private function assignAccessCard(Tenant $tenant, ?Room $room = null): void
    {
        if (!Schema::hasColumn('tenants', 'access_card_number')) {
            return;
        }

        $roomNumber = $this->getRoomNumber($room) ?? 1;

        $tenant->access_card_number = $roomNumber;

        if (Schema::hasColumn('tenants', 'rfid_code')) {
            $tenant->rfid_code = $this->generateCardCode($roomNumber);
        }

        $tenant->status = 'active';
        $tenant->save();
    }

    private function getRoomNumber(?Room $room): ?int
    {
        if (!$room || empty($room->room_number)) {
            return null;
        }

        preg_match('/\d+/', $room->room_number, $match);

        return isset($match[0]) ? (int) $match[0] : null;
    }

    private function generateCardCode(int $cardNumber): string
    {
        if ($cardNumber === 1) {
            return '95 0D 02 07';
        }
        if ($cardNumber === 2) {
            return 'CC FB 45 03';
        }

        do {
            $code = strtoupper(
                str_pad(dechex(random_int(0, 255)), 2, '0', STR_PAD_LEFT) . ' ' .
                    str_pad(dechex(random_int(0, 255)), 2, '0', STR_PAD_LEFT) . ' ' .
                    str_pad(dechex(random_int(0, 255)), 2, '0', STR_PAD_LEFT) . ' ' .
                    str_pad(dechex(random_int(0, 255)), 2, '0', STR_PAD_LEFT)
            );
        } while (Tenant::where('rfid_code', $code)->exists());

        return $code;
    }

    public function show(Booking $booking)
    {
        return view('admin.bookings.show', compact('booking'));
    }

    public function edit(Booking $booking)
    {
        return view('admin.bookings.edit', compact('booking'));
    }

    public function update(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,confirmed,cancelled',
        ]);

        $booking->update($validated);

        return redirect()->route('admin.bookings.index')
            ->with('success', 'Booking updated successfully');
    }

    public function destroy(Booking $booking)
    {
        if ($booking->room) {
            $booking->room->update(['status' => 'available']);
        }

        $booking->delete();

        return redirect()->route('admin.bookings.index')
            ->with('success', 'Booking deleted successfully');
    }

    public function approve(Booking $booking)
    {
        // Cek jika booking sudah dibayar
        if (in_array($booking->payment_status, ['paid', 'success', 'settlement', 'capture'])) {
            return back()->with('info', 'Booking ini sudah di-approve sebelumnya.');
        }

        DB::transaction(function () use ($booking) {
            $booking->update([
                'payment_status' => 'paid',
                'payment_date' => now(),
            ]);

            if ($booking->room) {
                $booking->room->update(['status' => 'occupied']);
            }

            if ($booking->tenant) {
                $booking->tenant->update([
                    'status' => 'active',
                    'room_id' => $booking->room_id,
                ]);
            }

            // Buat payment record jika belum ada (supaya konsisten di daftar pembayaran)
            $existingPayment = Payment::where('booking_id', $booking->id)
                ->where('payment_status', 'success')
                ->first();

            if (!$existingPayment) {
                Payment::create([
                    'booking_id' => $booking->id,
                    'amount' => $booking->total_amount,
                    'payment_method' => $booking->payment_method ?? $booking->midtrans_payment_type ?? 'manual',
                    'payment_status' => 'success',
                    'transaction_id' => $booking->midtrans_transaction_id ?? ('APPROVE-' . $booking->id . '-' . time()),
                    'paid_at' => now(),
                ]);
            }
        });

        // RFID tidak otomatis di-assign — admin akan assign manual setelah pembayaran
        return back()->with('success', 'Booking berhasil di-approve. Silakan assign RFID untuk akses kamar penghuni.');
    }

    /**
     * Admin assigns RFID to tenant after booking is paid
     */
    public function assignRfid(Request $request, Booking $booking)
    {
        $booking->load(['tenant', 'room']);

        // Pastikan booking sudah dibayar
        if (!in_array($booking->payment_status, ['paid', 'success', 'settlement', 'capture'])) {
            return back()->with('error', 'RFID hanya bisa di-assign untuk booking yang sudah dibayar.');
        }

        $validated = $request->validate([
            'rfid_code' => 'required|string|max:50',
        ]);

        // Cek RFID sudah terdaftar ke tenant lain
        $existingTenant = Tenant::where('rfid_code', $validated['rfid_code'])
            ->where('id', '!=', $booking->tenant_id)
            ->first();

        if ($existingTenant) {
            return back()->with('error', 'Kode RFID sudah terdaftar ke penghuni lain (' . $existingTenant->name . ').');
        }

        if ($booking->tenant) {
            $booking->tenant->update([
                'rfid_code' => $validated['rfid_code'],
                'room_id' => $booking->room_id,
            ]);
        }

        return back()->with('success', 'RFID berhasil di-assign ke ' . ($booking->tenant->name ?? 'tenant') . ' untuk Kamar ' . ($booking->room->room_number ?? '-') . '.');
    }

    public function reject(Booking $booking)
    {
        $booking->update(['payment_status' => 'cancelled']);
        if ($booking->room) {
            $booking->room->update(['status' => 'available']);
        }

        return back()->with('success', 'Booking rejected');
    }

    public function cancel(Booking $booking)
    {
        $booking->update(['payment_status' => 'cancelled']);
        if ($booking->room) {
            $booking->room->update(['status' => 'available']);
        }

        return back()->with('success', 'Booking cancelled');
    }

    public function myBookings()
    {
        return $this->userHistory();
    }

    public function userHistory()
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu');
        }

        $tenant = Tenant::where('email', $user->email)->first();

        $bookings = $tenant
            ? Booking::where('tenant_id', $tenant->id)->with('room')->latest()->paginate(10)
            : Booking::whereRaw('1 = 0')->with('room')->latest()->paginate(10);

        return view('frontend.booking.history', compact('bookings'));
    }

    public function bookingDetail(Booking $booking)
    {
        return $this->userShow($booking);
    }

    public function userShow(Booking $booking)
    {
        $tenant = Tenant::where('email', Auth::user()->email)->firstOrFail();

        if ($booking->tenant_id !== $tenant->id) {
            abort(403);
        }

        return view('frontend.booking.show', compact('booking'));
    }

    public function extendBooking(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            'duration_months' => 'required|integer|min:1|max:12',
        ]);

        $tenant = Tenant::where('email', Auth::user()->email)->firstOrFail();

        if ($booking->tenant_id !== $tenant->id) {
            abort(403);
        }

        if (!in_array($booking->payment_status, ['paid', 'success', 'settlement'])) {
            return back()->with('error', 'Hanya booking yang sudah lunas yang bisa ditambah bulan.');
        }

        $durationMonths = (int) $validated['duration_months'];
        $room = $booking->room;
        $startDate = $booking->end_date && $booking->end_date->isFuture()
            ? $booking->end_date->copy()
            : now();

        $newBooking = Booking::create([
            'booking_date' => now(),
            'tenant_id' => $tenant->id,
            'room_id' => $booking->room_id,
            'start_date' => $startDate,
            'end_date' => $startDate->copy()->addMonths($durationMonths),
            'duration_months' => $durationMonths,
            'total_amount' => ($room->price ?? 500000) * $durationMonths,
            'payment_status' => 'pending',
        ]);

        return redirect()->route('payment.show', $newBooking)
            ->with('success', 'Silakan selesaikan pembayaran untuk menambah masa sewa.');
    }

    /**
     * Get active booking for a user (paid & not expired)
     */
    private function getActiveBookingForUser($user): ?Booking
    {
        $tenant = Tenant::where('email', $user->email)->first();

        if (!$tenant) {
            return null;
        }

        return Booking::with('room')
            ->where('tenant_id', $tenant->id)
            ->whereIn('payment_status', ['paid', 'success', 'settlement', 'capture'])
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', now());
            })
            ->latest('end_date')
            ->first();
    }

    /**
     * Synchronize pending bookings with successful payments
     */
    public function syncPaymentStatus()
    {
        try {
            DB::beginTransaction();
            $updatedCount = 0;

            // Get pending bookings
            $bookings = Booking::where('payment_status', 'pending')->get();

            foreach ($bookings as $booking) {
                $hasPayment = Payment::where('booking_id', $booking->id)
                    ->where('payment_status', 'success')
                    ->exists();

                if ($hasPayment) {
                    $booking->update([
                        'payment_status' => 'paid',
                        'payment_date' => now(),
                    ]);

                    if ($booking->room) {
                        $booking->room->update(['status' => 'occupied']);
                    }

                    if ($booking->tenant) {
                        $booking->tenant->update([
                            'status' => 'active',
                            'room_id' => $booking->room_id,
                        ]);
                    }
                    $updatedCount++;
                }
            }

            DB::commit();
            return back()->with('success', "Sinkronisasi berhasil! {$updatedCount} data pemesanan & status penghuni telah diperbaiki.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal melakukan sinkronisasi: ' . $e->getMessage());
        }
    }
}
