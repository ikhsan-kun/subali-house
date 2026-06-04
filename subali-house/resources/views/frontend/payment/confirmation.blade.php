@extends('layouts.frontend')

@section('title', 'Konfirmasi Pembayaran - Subali House')

@section('content')
@php
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $formatTanggal = function ($date) use ($bulan) {
        if (!$date) return '-';
        $date = \Carbon\Carbon::parse($date);
        return $date->format('d') . ' ' . $bulan[(int)$date->format('m')] . ' ' . $date->format('Y');
    };
@endphp

<style>
    :root {
        --nav: #0d3b66;
        --nav-hover: #092c4c;
        --red1: #dc2626;
        --red2: #ef4444;
    }

    .payment-card {
        border: none;
        border-radius: 18px;
        box-shadow: 0 12px 35px rgba(0,0,0,.08);
        overflow: hidden;
    }

    .payment-card .card-header {
        background: #fff;
        border-bottom: 1px solid #eef2f7;
        padding: 18px 24px;
    }

    .payment-card .card-header h4 {
        margin: 0;
        color: #1f2937;
        font-weight: 800;
    }

    .summary-box {
        background: linear-gradient(135deg, var(--red1), var(--red2));
        color: #fff;
        border-radius: 16px;
        padding: 22px;
        margin-bottom: 24px;
        box-shadow: 0 14px 34px rgba(220, 38, 38, .22);
    }

    .summary-box h5,
    .summary-box p,
    .summary-box strong,
    .summary-box h4 {
        color: #fff;
    }

    .summary-box hr {
        border-color: rgba(255,255,255,.35);
        opacity: 1;
    }

    .method-title {
        font-weight: 800;
        color: #1f2937;
        margin-bottom: 14px;
    }

    .form-label {
        font-weight: 700;
        color: #1f2937;
    }

    .form-control,
    .form-select {
        border: 1.5px solid rgba(13, 59, 102, .28);
        border-radius: 12px;
        padding: 12px 14px;
    }

    .form-control:focus,
    .form-select:focus {
        border-color: var(--nav);
        box-shadow: 0 0 0 .2rem rgba(13, 59, 102, .12);
    }

    .form-select {
        color: var(--nav);
        font-weight: 600;
    }

    .btn-pay {
        background: var(--nav);
        border-color: var(--nav);
        color: #fff;
        border-radius: 12px;
        padding: 13px 18px;
        font-weight: 800;
        font-size: 1.05rem;
    }

    .btn-pay:hover {
        background: var(--nav-hover);
        border-color: var(--nav-hover);
        color: #fff;
    }
</style>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card payment-card">
                <div class="card-header">
                    <h4><i class="bi bi-credit-card"></i> Konfirmasi Pembayaran</h4>
                </div>

                <div class="card-body p-4">
                    <div class="summary-box">
                        <h5>Ringkasan Pemesanan</h5>
                        <hr>
                        <div class="row">
                            <div class="col-6">
                                <p class="mb-1"><strong>Kamar:</strong></p>
                                <p class="mb-1"><strong>Periode:</strong></p>
                                <p class="mb-1"><strong>Durasi:</strong></p>
                            </div>
                            <div class="col-6 text-end">
                                <p class="mb-1">{{ $booking->room->room_number ?? '-' }}</p>
                                <p class="mb-1">{{ $formatTanggal($booking->start_date) }} - {{ $booking->end_date ? $formatTanggal($booking->end_date) : '-' }}</p>
                                <p class="mb-1">{{ $booking->duration_months }} bulan</p>
                            </div>
                        </div>
                        <hr>
                        <h4 class="mb-0 text-end">Total: Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</h4>
                    </div>

                    <h5 class="method-title">Pilih Metode Pembayaran</h5>

                    <form action="{{ route('payment.confirmation.store', $booking) }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label">Metode Pembayaran <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                <option value="qris">QRIS</option>
                                <option value="gopay">GoPay</option>
                                <option value="shopeepay">ShopeePay</option>
                                <option value="dana">DANA</option>
                                <option value="other">Lainnya</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nama Pengirim</label>
                            <input type="text" name="sender_name" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Nomor Rekening/HP</label>
                            <input type="text" name="sender_account" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Tanggal Transfer</label>
                            <input type="date" name="transfer_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Bukti Transfer (Upload)</label>
                            <input type="file" name="proof_image" class="form-control" accept="image/*">
                            <small class="text-muted">Format: JPG, PNG. Maks 2MB</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Catatan (opsional)</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-pay btn-lg">
                                <i class="bi bi-check-circle"></i> Kirim Konfirmasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection