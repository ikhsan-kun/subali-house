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

    $hasExistingOrder = !empty($booking->midtrans_order_id);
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
        --amber: #d97706;
        --amber-soft: rgba(217, 119, 6, .10);
        --amber-line: rgba(217, 119, 6, .30);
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

    .summary-box h5 { color: var(--red); font-weight: 850; margin-bottom: 18px; }
    .summary-box hr { border-color: var(--red-line); opacity: 1; }
    .summary-box p, .summary-box strong { color: var(--dark); font-weight: 700; }
    .summary-total { color: var(--red); font-weight: 900; margin-bottom: 0; }

    .method-title { color: var(--dark); font-weight: 850; margin-bottom: 14px; }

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

    .btn-check-status {
        background: var(--amber);
        border: 1px solid var(--amber);
        color: white;
        border-radius: 14px;
        padding: 12px 20px;
        font-size: 15px;
        font-weight: 800;
        transition: .25s;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
    }

    .btn-check-status:hover {
        background: #b45309;
        border-color: #b45309;
        color: white;
        transform: translateY(-2px);
    }

    .secure-text {
        color: var(--muted);
        font-size: 14px;
        text-align: center;
    }

    /* Banner pembayaran sebelumnya */
    .resume-banner {
        background: var(--amber-soft);
        border: 1px solid var(--amber-line);
        border-radius: 16px;
        padding: 20px 22px;
        margin-bottom: 24px;
    }

    .resume-banner .resume-title {
        color: var(--amber);
        font-weight: 850;
        margin-bottom: 8px;
        font-size: 15px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .resume-banner p {
        color: var(--dark);
        margin-bottom: 14px;
        font-size: 14px;
        line-height: 1.6;
    }

    .order-id-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: rgba(13, 59, 102, .08);
        border: 1px solid rgba(13, 59, 102, .20);
        border-radius: 8px;
        padding: 5px 12px;
        font-size: 13px;
        font-weight: 700;
        color: var(--nav);
        margin-bottom: 14px;
        font-family: monospace;
        letter-spacing: 0.5px;
    }

    .divider-or {
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 20px 0;
        color: var(--muted);
        font-size: 13px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .divider-or::before,
    .divider-or::after {
        content: '';
        flex: 1;
        height: 1px;
        background: #e5e7eb;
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

                    {{-- Flash Messages --}}
                    @if(session('success'))
                        <div class="alert alert-success d-flex align-items-center gap-2 mb-4">
                            <i class="bi bi-check-circle-fill fs-5"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif
                    @if(session('info'))
                        <div class="alert alert-info d-flex align-items-center gap-2 mb-4">
                            <i class="bi bi-info-circle-fill fs-5"></i>
                            <span>{{ session('info') }}</span>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
                            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    {{-- Ringkasan Pemesanan --}}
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
                                    {{ $formatTanggal($booking->start_date) }} – {{ $formatTanggal($booking->end_date) }}
                                </p>
                                <p class="mb-2">{{ $booking->duration_months }} Bulan</p>
                            </div>
                        </div>
                        <hr>
                        <h3 class="text-end summary-total">
                            Total: Rp {{ number_format($booking->total_amount, 0, ',', '.') }}
                        </h3>
                    </div>

                    {{-- Banner: Ada sesi pembayaran sebelumnya --}}
                    @if($hasExistingOrder)
                        <div class="resume-banner">
                            <div class="resume-title">
                                <i class="bi bi-clock-history"></i>
                                Ada Sesi Pembayaran Sebelumnya
                            </div>
                            <div class="order-id-badge">
                                <i class="bi bi-hash"></i>
                                Order ID: {{ $booking->midtrans_order_id }}
                            </div>
                            <p>
                                Anda sudah memulai pembayaran sebelumnya. Klik <strong>Cek Status</strong> untuk memeriksa apakah pembayaran sudah berhasil,
                                atau klik <strong>Bayar Ulang</strong> di bawah untuk mencoba metode pembayaran lain.
                            </p>
                            <a href="{{ route('payment.check-status', $booking) }}" class="btn-check-status" id="btn-check-status">
                                <span class="spinner-border spinner-border-sm d-none" id="check-spinner" role="status"></span>
                                <i class="bi bi-arrow-repeat" id="check-icon"></i>
                                Cek Status Pembayaran
                            </a>
                        </div>

                        <div class="divider-or">atau bayar ulang dengan metode lain</div>
                    @endif

                    {{-- Metode Pembayaran --}}
                    <h4 class="method-title">Metode Pembayaran</h4>

                    <div class="mb-3">
                        <select name="payment_method" id="paymentMethod" class="form-select">
                            <option value="" selected disabled>-- Pembayaran via Midtrans --</option>
                            <option value="midtrans">Semua Metode (QRIS, VA, E-Wallet, Kartu Kredit)</option>
                        </select>
                    </div>

                    <button type="button" id="pay-button" class="btn btn-pay w-100">
                        <i class="bi bi-credit-card"></i>
                        {{ $hasExistingOrder ? 'Bayar Ulang / Ganti Metode' : 'Bayar Sekarang' }}
                    </button>

                    <hr class="my-4">

                    <div class="secure-text">
                        <i class="bi bi-shield-check text-success"></i>
                        Pembayaran aman dan terenkripsi melalui <strong>Midtrans</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
{{-- Midtrans Snap SDK --}}
<script src="{{ config('services.midtrans.is_production')
    ? 'https://app.midtrans.com/snap/snap.js'
    : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
    data-client-key="{{ $midtransClientKey }}">
</script>

<script>
    const CSRF_TOKEN       = '{{ csrf_token() }}';
    const BOOKING_ID       = {{ $booking->id }};
    const SUCCESS_ENDPOINT = '{{ route("payment.snap-success") }}';
    const CALLBACK_URL     = '{{ route("payment.callback") }}';

    /* ── Loading overlay ── */
    function showOverlay(msg) {
        let el = document.getElementById('pay-overlay');
        if (!el) {
            el = document.createElement('div');
            el.id = 'pay-overlay';
            el.style.cssText = [
                'position:fixed;inset:0;background:rgba(13,59,102,.70);',
                'display:flex;flex-direction:column;align-items:center;',
                'justify-content:center;z-index:9999;color:#fff;',
                'gap:16px;font-size:18px;font-weight:700;'
            ].join('');
            el.innerHTML = '<div class="spinner-border text-light" style="width:52px;height:52px;"></div>'
                         + '<div id="pay-overlay-msg"></div>';
            document.body.appendChild(el);
        }
        document.getElementById('pay-overlay-msg').textContent = msg || 'Memproses pembayaran…';
        el.style.display = 'flex';
    }

    function hideOverlay() {
        const el = document.getElementById('pay-overlay');
        if (el) el.style.display = 'none';
    }

    /* ── Kirim sukses ke server ── */
    async function markPaymentSuccess(orderId, result) {
        showOverlay('Menyimpan status pembayaran…');
        try {
            const res = await fetch(SUCCESS_ENDPOINT, {
                method : 'POST',
                headers: {
                    'Content-Type' : 'application/json',
                    'X-CSRF-TOKEN' : CSRF_TOKEN,
                    'Accept'       : 'application/json',
                },
                body: JSON.stringify({
                    booking_id : BOOKING_ID,
                    order_id   : orderId,
                    result     : result,
                }),
            });
            const data = await res.json();
            if (data.success && data.redirect) {
                window.location.href = data.redirect;
            } else {
                // Fallback: minta server cek ulang via callback
                window.location.href = CALLBACK_URL + '?order_id=' + orderId;
            }
        } catch (e) {
            console.error('markPaymentSuccess error:', e);
            window.location.href = CALLBACK_URL + '?order_id=' + orderId;
        }
    }

    /* ── Klik Bayar Sekarang ── */
    document.getElementById('pay-button').addEventListener('click', async function () {
        const payBtn = this;
        payBtn.disabled = true;
        payBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memuat…';
        showOverlay('Menghubungi Midtrans…');

        try {
            const response = await fetch('{{ route("payment.snap-token", $booking) }}', {
                method : 'POST',
                headers: {
                    'Content-Type' : 'application/json',
                    'X-CSRF-TOKEN' : CSRF_TOKEN,
                },
            });

            const data = await response.json();
            hideOverlay();

            if (data.success && data.token) {
                snap.pay(data.token, {
                    onSuccess: function (result) {
                        markPaymentSuccess(data.order_id, result);
                    },
                    onPending: function (result) {
                        // Pending (misalnya VA / bank transfer) → cek status via callback
                        window.location.href = CALLBACK_URL + '?order_id=' + data.order_id;
                    },
                    onError: function (result) {
                        hideOverlay();
                        alert('Terjadi kesalahan pada pembayaran. Silakan coba lagi.');
                        payBtn.disabled = false;
                        payBtn.innerHTML = '<i class="bi bi-credit-card"></i> Bayar Ulang / Ganti Metode';
                    },
                    onClose: function () {
                        hideOverlay();
                        payBtn.disabled = false;
                        payBtn.innerHTML = '<i class="bi bi-credit-card"></i> Bayar Ulang / Ganti Metode';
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
            alert('Gagal terhubung ke server pembayaran. Periksa koneksi internet Anda.');
            payBtn.disabled = false;
            payBtn.innerHTML = '<i class="bi bi-credit-card"></i> Bayar Sekarang';
        }
    });

    /* ── Animasi tombol Cek Status ── */
    const btnCheckStatus = document.getElementById('btn-check-status');
    if (btnCheckStatus) {
        btnCheckStatus.addEventListener('click', function (e) {
            const spinner = document.getElementById('check-spinner');
            const icon    = document.getElementById('check-icon');
            if (spinner) spinner.classList.remove('d-none');
            if (icon)    icon.classList.add('d-none');
            this.style.pointerEvents = 'none';
            this.style.opacity = '0.8';
            // Biarkan navigate ke href (tidak preventDefault)
        });
    }
</script>
@endpush