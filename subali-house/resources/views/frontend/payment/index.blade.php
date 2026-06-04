@extends('layouts.frontend')

@section('title', 'Pembayaran - Subali House')

@section('content')
@php
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $formatTanggal = function ($date) use ($bulan) {
        if (!$date) return '-';
        return $date->format('d') . ' ' . $bulan[(int) $date->format('m')] . ' ' . $date->format('Y');
    };
@endphp

<style>
    :root {
        --nav: #0d3b66;
        --accent: #155f9e;
        --soft: #f4f8fc;
        --dark: #1f2937;
        --muted: #6b7280;
        --red: #dc2626;
        --red-soft: rgba(220, 38, 38, .12);
        --red-line: rgba(220, 38, 38, .28);
    }

    .payment-card {
        border: 0;
        border-radius: 18px;
        box-shadow: 0 18px 50px rgba(13, 59, 102, .10);
        overflow: hidden;
    }

    .payment-title {
        color: var(--dark);
        font-weight: 850;
        margin-bottom: 28px;
    }

    .summary-box {
        background: var(--red-soft);
        color: var(--dark);
        border: 1px solid var(--red-line);
        border-radius: 20px;
        padding: 24px;
        margin-bottom: 28px;
        box-shadow: 0 18px 42px rgba(220, 38, 38, .08);
    }

    .summary-box h5 {
        color: var(--red);
        font-weight: 850;
        margin-bottom: 18px;
    }

    .summary-box hr {
        border-color: var(--red-line);
        opacity: 1;
    }

    .summary-box p,
    .summary-box strong {
        color: var(--dark);
        font-weight: 700;
    }

    .summary-total {
        color: var(--red);
        font-weight: 900;
        margin-bottom: 0;
    }

    .method-title {
        color: var(--dark);
        font-weight: 850;
        margin-bottom: 14px;
    }

    .form-select {
        border: 2px solid rgba(13, 59, 102, .30);
        border-radius: 14px;
        padding: 14px 16px;
        color: var(--nav);
        font-weight: 750;
        background-color: #fff;
    }

    .form-select:focus {
        border-color: var(--nav);
        box-shadow: 0 0 0 .22rem rgba(13, 59, 102, .15);
    }

    .btn-pay {
        background: var(--nav);
        border: 1px solid var(--nav);
        color: white;
        border-radius: 14px;
        padding: 14px 20px;
        font-size: 18px;
        font-weight: 850;
        box-shadow: 0 14px 34px rgba(13, 59, 102, .20);
        transition: .25s;
    }

    .btn-pay:hover {
        background: #092c4c;
        border-color: #092c4c;
        color: white;
        transform: translateY(-2px);
    }

    .secure-text {
        color: var(--muted);
        font-size: 14px;
        text-align: center;
    }
</style>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card payment-card">
                <div class="card-body p-4">
                    <h3 class="payment-title">
                        <i class="bi bi-credit-card"></i> Pembayaran
                    </h3>

                    <div class="summary-box">
                        <h5>Ringkasan Pemesanan</h5>
                        <hr>

                        <div class="row">
                            <div class="col-6">
                                <p class="mb-2"><strong>Kamar:</strong></p>
                                <p class="mb-2"><strong>Periode:</strong></p>
                                <p class="mb-2"><strong>Durasi:</strong></p>
                            </div>

                            <div class="col-6 text-end">
                                <p class="mb-2">{{ $booking->room->room_number ?? '-' }}</p>
                                <p class="mb-2">
                                    {{ $formatTanggal($booking->start_date) }} - {{ $formatTanggal($booking->end_date) }}
                                </p>
                                <p class="mb-2">{{ $booking->duration_months }} Bulan</p>
                            </div>
                        </div>

                        <hr>

                        <h3 class="text-end summary-total">
                            Total: Rp {{ number_format($booking->total_amount, 0, ',', '.') }}
                        </h3>
                    </div>

                    <h4 class="method-title">Metode Pembayaran</h4>

                    <div class="mb-3">
                        <select name="payment_method" id="paymentMethod" class="form-select">
                            <option value="" selected disabled>-- Pembayaran Otomatis Midtrans --</option>
                            <option value="midtrans">Semua Metode (QRIS, VA, E-Wallet)</option>
                        </select>
                    </div>

                    <button type="button" id="pay-button" class="btn btn-pay w-100">
                        <i class="bi bi-credit-card"></i> Bayar Sekarang
                    </button>

                    <hr class="my-4">

                    <div class="secure-text">
                        <i class="bi bi-shield-check"></i> Pembayaran aman melalui Midtrans
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection

@push('scripts')
<!-- Midtrans Snap SDK -->
<script src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ $midtransClientKey }}"></script>

<script>
    const CSRF_TOKEN   = '{{ csrf_token() }}';
    const BOOKING_ID   = {{ $booking->id }};
    const SUCCESS_ENDPOINT = '{{ route("payment.snap-success") }}';
    const CALLBACK_URL = '{{ route("payment.callback") }}';

    // Loading overlay
    function showOverlay(msg) {
        let el = document.getElementById('pay-overlay');
        if (!el) {
            el = document.createElement('div');
            el.id = 'pay-overlay';
            el.style.cssText = 'position:fixed;inset:0;background:rgba(13,59,102,.65);display:flex;flex-direction:column;align-items:center;justify-content:center;z-index:9999;color:#fff;gap:16px;font-size:18px;font-weight:700;';
            el.innerHTML = '<div class="spinner-border text-light" style="width:48px;height:48px;"></div><div id="pay-overlay-msg"></div>';
            document.body.appendChild(el);
        }
        document.getElementById('pay-overlay-msg').textContent = msg || 'Memproses pembayaran…';
        el.style.display = 'flex';
    }
    function hideOverlay() {
        const el = document.getElementById('pay-overlay');
        if (el) el.style.display = 'none';
    }

    async function markPaymentSuccess(orderId, result) {
        showOverlay('Menyimpan status pembayaran…');
        try {
            const res = await fetch(SUCCESS_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    booking_id: BOOKING_ID,
                    order_id:   orderId,
                    result:     result,
                }),
            });
            const data = await res.json();
            if (data.success && data.redirect) {
                window.location.href = data.redirect;
            } else {
                // Fallback: go to callback so server can re-check
                window.location.href = CALLBACK_URL + '?order_id=' + orderId;
            }
        } catch (e) {
            console.error('markPaymentSuccess error:', e);
            window.location.href = CALLBACK_URL + '?order_id=' + orderId;
        }
    }

    document.getElementById('pay-button').onclick = async function () {
        const payBtn = this;
        payBtn.disabled = true;
        payBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Memuat…';
        showOverlay('Menghubungi Midtrans…');

        try {
            const response = await fetch('{{ route("payment.snap-token", $booking) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
            });

            const data = await response.json();
            hideOverlay();

            if (data.success && data.token) {
                snap.pay(data.token, {
                    onSuccess: function (result) {
                        // Immediately persist success to DB without relying on webhook
                        markPaymentSuccess(data.order_id, result);
                    },
                    onPending: function (result) {
                        // Pending: let callback page show info
                        window.location.href = CALLBACK_URL + '?order_id=' + data.order_id;
                    },
                    onError: function (result) {
                        hideOverlay();
                        alert('Terjadi kesalahan pada pembayaran. Silakan coba lagi.');
                        payBtn.disabled = false;
                        payBtn.innerHTML = '<i class="bi bi-credit-card"></i> Bayar Sekarang';
                    },
                    onClose: function () {
                        hideOverlay();
                        payBtn.disabled = false;
                        payBtn.innerHTML = '<i class="bi bi-credit-card"></i> Bayar Sekarang';
                    },
                });
            } else {
                hideOverlay();
                alert('Gagal mendapatkan token pembayaran: ' + (data.message || 'Error tidak diketahui'));
                payBtn.disabled = false;
                payBtn.innerHTML = '<i class="bi bi-credit-card"></i> Bayar Sekarang';
            }
        } catch (err) {
            console.error(err);
            hideOverlay();
            alert('Gagal terhubung ke server pembayaran.');
            payBtn.disabled = false;
            payBtn.innerHTML = '<i class="bi bi-credit-card"></i> Bayar Sekarang';
        }
    };
</script>
@endpush