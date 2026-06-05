<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\Booking;
use App\Models\Payment;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    protected MidtransService $midtransService;

    public function __construct(MidtransService $midtransService)
    {
        $this->midtransService = $midtransService;
    }

    /**
     * Display payment page
     */
    public function show(Booking $booking)
    {
        $booking->load(['tenant', 'room']);

        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login untuk mengakses halaman pembayaran.');
        }

        $tenant = Tenant::where('email', Auth::user()->email)->first();
        if (!$tenant || $booking->tenant_id !== $tenant->id) {
            abort(403, 'Unauthorized access to payment.');
        }

        $midtransClientKey = $this->midtransService->getClientKey();
        $eWallets = $this->midtransService->getAvailableEWallets();

        return view('frontend.payment.index', compact(
            'booking',
            'midtransClientKey',
            'eWallets'
        ));
    }

    /**
     * Get Snap Token
     */
    public function getSnapToken(Request $request, Booking $booking)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $tenant = Tenant::where('email', Auth::user()->email)->first();
        if (!$tenant || $booking->tenant_id !== $tenant->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        try {
            $result = $this->midtransService->createSnapToken($booking);
            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating Snap token: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Payment callback (redirect from Midtrans)
     */
    public function callback(Request $request)
    {
        $orderId = $request->get('order_id');

        if (!$orderId) {
            return redirect()->route('home')
                ->with('error', 'Invalid payment callback.');
        }

        $booking = Booking::where('midtrans_order_id', $orderId)->first();

        if (!$booking) {
            return redirect()->route('home')
                ->with('error', 'Booking not found.');
        }

        // Check transaction status
        $result = $this->midtransService->getTransactionStatus($orderId);

        if ($result['success']) {
            $status = $result['status'];

            switch ($status) {
                case 'settlement':
                case 'capture':
                    try {
                        DB::beginTransaction();

                        // Only write if not already paid
                        if (!in_array($booking->payment_status, ['paid', 'success', 'settlement', 'capture'])) {
                            $transactionId = $result['response']['transaction_id'] ?? ('TX-' . time());
                            $paymentType = $result['payment_type'] ?? 'midtrans';

                            $booking->update([
                                'payment_status' => Booking::PAYMENT_PAID,
                                'payment_date' => now(),
                                'midtrans_payment_type' => $paymentType,
                                'midtrans_transaction_id' => $transactionId,
                            ]);

                            $existingPayment = Payment::where('booking_id', $booking->id)
                                ->where('payment_status', Payment::STATUS_SUCCESS)
                                ->first();

                            if (!$existingPayment) {
                                Payment::create([
                                    'booking_id' => $booking->id,
                                    'amount' => $booking->total_amount,
                                    'payment_method' => $paymentType,
                                    'payment_status' => Payment::STATUS_SUCCESS,
                                    'transaction_id' => $transactionId,
                                    'paid_at' => now(),
                                ]);
                            }

                            if ($booking->room) {
                                $booking->room->update(['status' => Room::STATUS_OCCUPIED]);
                            }

                            if ($booking->tenant) {
                                $booking->tenant->update([
                                    'status' => Tenant::STATUS_ACTIVE,
                                    'room_id' => $booking->room_id,
                                ]);
                            }
                        }
                        DB::commit();
                    } catch (\Exception $e) {
                        DB::rollBack();
                        \Illuminate\Support\Facades\Log::error('Callback database update failed: ' . $e->getMessage());
                    }

                    return redirect()->route('booking.success', $booking)
                        ->with('success', 'Pembayaran berhasil! Selamat, Anda resmi menjadi penghuni Subali House.');

                case 'pending':
                    return redirect()->route('payment.show', $booking)
                        ->with('info', 'Pembayaran masih pending. Silakan selesaikan pembayaran.');

                case 'expire':
                    $booking->update(['payment_status' => Booking::PAYMENT_EXPIRED]);
                    return redirect()->route('payment.show', $booking)
                        ->with('error', 'Pembayaran expired. Silakan lakukan pemesanan ulang.');

                case 'cancel':
                case 'deny':
                    $booking->update(['payment_status' => Booking::PAYMENT_CANCELLED]);
                    return redirect()->route('payment.show', $booking)
                        ->with('error', 'Pembayaran dibatalkan.');

                default:
                    return redirect()->route('payment.show', $booking);
            }
        }

        return redirect()->route('payment.show', $booking)
            ->with('error', 'Gagal memverifikasi pembayaran.');
    }

    /**
     * Handle Snap payment success directly from browser (via AJAX POST)
     * This fires when Midtrans onSuccess callback runs in the browser.
     * More reliable than GET callback in sandbox (webhook may not have fired yet).
     */
    public function handleSnapSuccess(Request $request)
    {
        $request->validate([
            'booking_id' => 'required|integer',
            'order_id'   => 'required|string',
            'result'     => 'nullable|array',
        ]);

        $booking = Booking::with(['tenant', 'room'])->find($request->booking_id);

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking tidak ditemukan.'], 404);
        }

        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $tenant = Tenant::where('email', Auth::user()->email)->first();
        if (!$tenant || $booking->tenant_id !== $tenant->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        // Idempotency: already paid
        if (in_array($booking->payment_status, ['paid', 'success', 'settlement', 'capture'])) {
            return response()->json([
                'success'  => true,
                'redirect' => route('booking.success', $booking),
            ]);
        }

        try {
            DB::beginTransaction();

            $result        = $request->result ?? [];
            $transactionId = $result['transaction_id'] ?? ('TX-' . $request->order_id . '-' . time());
            $paymentType   = $result['payment_type'] ?? ($result['payment_method'] ?? 'midtrans');
            $grossAmount   = $result['gross_amount'] ?? $booking->total_amount;

            // Update booking
            $booking->update([
                'payment_status'           => Booking::PAYMENT_PAID,
                'payment_date'             => now(),
                'midtrans_payment_type'    => $paymentType,
                'midtrans_transaction_id'  => $transactionId,
                'midtrans_order_id'        => $request->order_id,
            ]);

            // Create payment record (dedup)
            $existingPayment = Payment::where('booking_id', $booking->id)
                ->where('payment_status', Payment::STATUS_SUCCESS)
                ->first();

            if (!$existingPayment) {
                Payment::create([
                    'booking_id'     => $booking->id,
                    'amount'         => $booking->total_amount,
                    'payment_method' => $paymentType,
                    'payment_status' => Payment::STATUS_SUCCESS,
                    'transaction_id' => $transactionId,
                    'midtrans_response' => $result ?: null,
                    'paid_at'        => now(),
                ]);
            }

            // Update room status
            if ($booking->room) {
                $booking->room->update(['status' => Room::STATUS_OCCUPIED]);
            }

            // Update tenant status
            if ($booking->tenant) {
                $booking->tenant->update([
                    'status'  => Tenant::STATUS_ACTIVE,
                    'room_id' => $booking->room_id,
                ]);
            }

            DB::commit();

            return response()->json([
                'success'  => true,
                'redirect' => route('booking.success', $booking),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('handleSnapSuccess failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Payment notification (webhook from Midtrans)
     */
    public function notification(Request $request)
    {
        $notification = $request->all();

        if (empty($notification)) {
            return response()->json(['success' => false], 400);
        }

        // ── Verifikasi Signature Midtrans ──────────────────────────────
        $orderId     = $notification['order_id']    ?? '';
        $statusCode  = $notification['status_code'] ?? '';
        $grossAmount = $notification['gross_amount'] ?? '';
        $serverKey   = config('services.midtrans.server_key');

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        $receivedSignature = $notification['signature_key'] ?? '';

        if (!hash_equals($expectedSignature, $receivedSignature)) {
            \Illuminate\Support\Facades\Log::warning('Midtrans webhook signature mismatch for order: ' . $orderId);
            return response()->json(['success' => false, 'message' => 'Invalid signature'], 403);
        }
        // ──────────────────────────────────────────────────────────────

        $result = $this->midtransService->processNotification($notification);
        return response()->json($result);
    }

    /**
     * Check status pembayaran yang sudah dimulai (untuk user dengan pembayaran pending)
     */
    public function checkStatus(Booking $booking)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $tenant = Tenant::where('email', Auth::user()->email)->first();
        if (!$tenant || $booking->tenant_id !== $tenant->id) {
            abort(403, 'Unauthorized access.');
        }

        // Jika booking sudah paid, langsung ke halaman sukses
        if (in_array($booking->payment_status, ['paid', 'success', 'settlement', 'capture'])) {
            return redirect()->route('booking.success', $booking)
                ->with('info', 'Pembayaran sudah dikonfirmasi sebelumnya.');
        }

        // Jika tidak ada order_id Midtrans, kembali ke halaman bayar
        if (!$booking->midtrans_order_id) {
            return redirect()->route('payment.show', $booking)
                ->with('info', 'Silakan selesaikan pembayaran.');
        }

        // Cek status ke Midtrans
        $result = $this->midtransService->getTransactionStatus($booking->midtrans_order_id);

        if (!$result['success']) {
            return redirect()->route('payment.show', $booking)
                ->with('error', 'Gagal memeriksa status pembayaran. Silakan coba bayar kembali.');
        }

        $status = $result['status'] ?? 'unknown';

        switch ($status) {
            case 'settlement':
            case 'capture':
                // Proses pembayaran sukses jika belum
                if (!in_array($booking->payment_status, ['paid', 'success', 'settlement', 'capture'])) {
                    try {
                        DB::beginTransaction();

                        $transactionId = $result['response']['transaction_id'] ?? ('TX-' . time());
                        $paymentType   = $result['payment_type'] ?? 'midtrans';

                        $booking->update([
                            'payment_status'          => Booking::PAYMENT_PAID,
                            'payment_date'            => now(),
                            'midtrans_payment_type'   => $paymentType,
                            'midtrans_transaction_id' => $transactionId,
                        ]);

                        $existingPayment = Payment::where('booking_id', $booking->id)
                            ->where('payment_status', Payment::STATUS_SUCCESS)
                            ->first();

                        if (!$existingPayment) {
                            Payment::create([
                                'booking_id'     => $booking->id,
                                'amount'         => $booking->total_amount,
                                'payment_method' => $paymentType,
                                'payment_status' => Payment::STATUS_SUCCESS,
                                'transaction_id' => $transactionId,
                                'paid_at'        => now(),
                            ]);
                        }

                        if ($booking->room) {
                            $booking->room->update(['status' => Room::STATUS_OCCUPIED]);
                        }
                        if ($booking->tenant) {
                            $booking->tenant->update([
                                'status'  => Tenant::STATUS_ACTIVE,
                                'room_id' => $booking->room_id,
                            ]);
                        }

                        DB::commit();
                    } catch (\Exception $e) {
                        DB::rollBack();
                        \Illuminate\Support\Facades\Log::error('checkStatus DB update failed: ' . $e->getMessage());
                    }
                }
                return redirect()->route('booking.success', $booking)
                    ->with('success', 'Pembayaran berhasil dikonfirmasi!');

            case 'pending':
                return redirect()->route('payment.show', $booking)
                    ->with('info', 'Pembayaran Anda sedang diproses oleh penyedia pembayaran. Silakan tunggu atau coba metode lain.');

            case 'expire':
                $booking->update(['payment_status' => Booking::PAYMENT_EXPIRED]);
                return redirect()->route('payment.show', $booking)
                    ->with('error', 'Sesi pembayaran sebelumnya sudah kedaluwarsa. Silakan mulai pembayaran baru.');

            case 'cancel':
            case 'deny':
                $booking->update(['payment_status' => Booking::PAYMENT_CANCELLED]);
                return redirect()->route('payment.show', $booking)
                    ->with('error', 'Pembayaran sebelumnya dibatalkan. Silakan mulai pembayaran baru.');

            default:
                return redirect()->route('payment.show', $booking)
                    ->with('info', 'Status pembayaran: ' . $status . '. Silakan hubungi admin jika ada masalah.');
        }
    }

    /**
     * Manual payment confirmation
     */
    public function confirmation(Request $request, Booking $booking)
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login untuk mengakses konfirmasi pembayaran.');
        }

        $tenant = Tenant::where('email', Auth::user()->email)->first();
        if (!$tenant || $booking->tenant_id !== $tenant->id) {
            abort(403, 'Unauthorized access to payment confirmation.');
        }

        // Cek jika booking sudah dibayar
        if (in_array($booking->payment_status, ['paid', 'success', 'settlement', 'capture'])) {
            return redirect()->route('booking.success', $booking)
                ->with('info', 'Pembayaran sudah dikonfirmasi sebelumnya.');
        }

        // Jika request GET, tampilkan form konfirmasi
        if ($request->isMethod('get')) {
            $booking->load(['tenant', 'room']);
            return view('frontend.payment.confirmation', compact('booking'));
        }

        // Jika request POST, proses konfirmasi pembayaran manual
        $validated = $request->validate([
            'payment_method' => 'required|string',
            'sender_name' => 'required|string|max:255',
            'sender_account' => 'required|string|max:255',
            'transfer_date' => 'required|date',
            'proof_image' => 'nullable|image|max:2048',
            'notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $proofPath = null;
            if ($request->hasFile('proof_image')) {
                $proofPath = $request->file('proof_image')->store('payment_proofs', 'public');
            }

            $transactionId = 'MANUAL-' . strtoupper(\Illuminate\Support\Str::random(10));

            // Status PENDING — menunggu konfirmasi admin
            Payment::create([
                'booking_id'        => $booking->id,
                'amount'            => $booking->total_amount,
                'payment_method'    => $validated['payment_method'],
                'payment_status'    => Payment::STATUS_PENDING,
                'transaction_id'    => $transactionId,
                'midtrans_response' => [
                    'sender_name'    => $validated['sender_name'],
                    'sender_account' => $validated['sender_account'],
                    'transfer_date'  => $validated['transfer_date'],
                    'proof_image'    => $proofPath,
                    'notes'          => $validated['notes'] ?? null,
                    'type'           => 'manual_confirmation',
                ],
            ]);

            // Booking tetap pending — tunggu admin konfirmasi
            // (status hanya berubah ke 'paid' saat admin klik Approve di dashboard)

            DB::commit();

            return redirect()->route('user.bookings')
                ->with('success', 'Konfirmasi pembayaran berhasil dikirim! Admin akan memverifikasi dalam 1x24 jam. Kamar akan aktif setelah dikonfirmasi.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())->withInput();
        }
    }

    // ==================== ADMIN METHODS ====================

    /**
     * Display all payments (Admin)
     */
    public function index(Request $request)
    {
        $query = Payment::with(['booking.tenant', 'booking.room']);

        // Filter by status
        if ($request->has('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        // Filter by date range
        if ($request->has('date_from')) {
            $query->whereDate('paid_at', '>=', $request->date_from);
        }
        if ($request->has('date_to')) {
            $query->whereDate('paid_at', '<=', $request->date_to);
        }

        $payments = $query->orderBy('created_at', 'desc')->paginate(15);

        return view('admin.payments.index', compact('payments'));
    }

    /**
     * Display payment detail (Admin)
     */
    public function showPayment(Payment $payment)
    {
        $payment->load(['booking.tenant', 'booking.room']);
        return view('admin.payments.show', compact('payment'));
    }

    /**
     * Confirm payment manually (Admin)
     */
    public function confirm(Payment $payment)
    {
        try {
            DB::beginTransaction();

            $payment->update([
                'payment_status' => Payment::STATUS_SUCCESS,
                'paid_at' => now(),
            ]);

            // Update booking
            $booking = $payment->booking;
            if (!$booking) {
                DB::rollBack();
                return redirect()->back()->with('error', 'Booking terkait tidak ditemukan.');
            }

            $booking->update([
                'payment_status' => Booking::PAYMENT_PAID,
                'payment_date' => now(),
            ]);

            // Update room
            if ($booking->room) {
                $booking->room->update(['status' => Room::STATUS_OCCUPIED]);
            }

            // Update tenant
            if ($booking->tenant) {
                $booking->tenant->update([
                    'status' => Tenant::STATUS_ACTIVE,
                    'room_id' => $booking->room_id,
                ]);
            }

            DB::commit();

            return redirect()->back()
                ->with('success', 'Pembayaran berhasil dikonfirmasi.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Reject payment (Admin)
     */
    public function reject(Payment $payment)
    {
        try {
            DB::beginTransaction();

            $payment->update([
                'payment_status' => Payment::STATUS_FAILED,
            ]);

            // Update booking
            $booking = $payment->booking;
            if ($booking) {
                $booking->update([
                    'payment_status' => Booking::PAYMENT_PENDING,
                ]);
            }

            DB::commit();

            return redirect()->back()
                ->with('success', 'Pembayaran berhasil ditolak.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Process payment (manual/simulation)
     */
    public function process(Request $request, Booking $booking)
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('error', 'Silakan login untuk mengakses pembayaran.');
        }

        $tenant = Tenant::where('email', Auth::user()->email)->first();
        if (!$tenant || $booking->tenant_id !== $tenant->id) {
            abort(403, 'Unauthorized access to payment processing.');
        }

        // Cek jika booking sudah dibayar (hindari duplikat)
        if (in_array($booking->payment_status, ['paid', 'success', 'settlement', 'capture'])) {
            return redirect()->route('user.bookings')->with('info', 'Pembayaran sudah dikonfirmasi sebelumnya.');
        }

        DB::beginTransaction();
        try {
            // Update booking
            $booking->update([
                'payment_status' => 'paid',
                'payment_date' => Carbon::now(),
            ]);

            // Buat payment record (hanya jika belum ada untuk booking ini)
            $existingPayment = Payment::where('booking_id', $booking->id)
                ->where('payment_status', Payment::STATUS_SUCCESS)
                ->first();

            if (!$existingPayment) {
                Payment::create([
                    'booking_id' => $booking->id,
                    'amount' => $booking->total_amount,
                    'payment_method' => $booking->payment_method ?? 'manual',
                    'payment_status' => Payment::STATUS_SUCCESS,
                    'transaction_id' => 'MANUAL-' . $booking->id . '-' . time(),
                    'paid_at' => now(),
                ]);
            }

            // Update room status
            if ($booking->room) {
                $booking->room->update(['status' => 'occupied']);
            }

            // Update tenant status dan room
            if ($booking->tenant) {
                $booking->tenant->update([
                    'status' => 'active',
                    'room_id' => $booking->room_id,
                ]);
            }

            DB::commit();

            return redirect()->route('user.bookings')->with('success', 'Pembayaran berhasil! Kamar telah aktif.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }
}
