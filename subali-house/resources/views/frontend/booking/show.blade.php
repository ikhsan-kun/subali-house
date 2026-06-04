@extends('layouts.frontend')

@section('title', 'Detail Pemesanan - Subali House')

@section('content')
@php
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $tgl = function ($date) use ($bulan) {
        return $date ? $date->format('d') . ' ' . $bulan[(int) $date->format('m')] . ' ' . $date->format('Y') : '-';
    };
@endphp

<style>
    :root {
        --nav: #0d3b66;
        --accent: #155f9e;
        --soft: #f4f8fc;
        --line: #dbe7f3;
        --dark: #1f2937;
        --muted: #6b7280;
    }

    .detail-title {
        color: var(--nav);
        font-weight: 800;
    }

    .detail-card {
        border: 1px solid var(--line);
        border-radius: 22px;
        box-shadow: 0 16px 45px rgba(13, 59, 102, 0.08);
        overflow: hidden;
    }

    .detail-header {
        background: linear-gradient(135deg, var(--nav), var(--accent));
        color: white;
        padding: 24px;
    }

    .info-box {
        background: var(--soft);
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 18px;
        height: 100%;
    }

    .info-label {
        color: var(--muted);
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 6px;
    }

    .info-value {
        color: var(--dark);
        font-size: 18px;
        font-weight: 800;
        margin-bottom: 0;
    }

    .price-text {
        color: var(--nav);
        font-size: 24px;
        font-weight: 900;
    }

    .btn-main {
        background: var(--nav);
        border-color: var(--nav);
        color: white;
        border-radius: 999px;
        font-weight: 700;
        padding: 10px 22px;
    }

    .btn-main:hover {
        background: #092c4c;
        border-color: #092c4c;
        color: white;
    }

    .btn-outline-main {
        border: 1px solid var(--nav);
        color: var(--nav);
        border-radius: 999px;
        font-weight: 700;
        padding: 10px 22px;
    }

    .btn-outline-main:hover {
        background: var(--nav);
        color: white;
    }
</style>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <h2 class="detail-title mb-0">
            <i class="bi bi-receipt"></i> Detail Pemesanan
        </h2>

        <a href="{{ route('my.bookings') }}" class="btn btn-outline-main">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="card detail-card">
        <div class="detail-header">
            <h4 class="mb-1 fw-bold">{{ $booking->room->room_number ?? '-' }}</h4>
            <p class="mb-0 opacity-75">Informasi lengkap pemesanan kamar Anda</p>
        </div>

        <div class="card-body p-4">
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="info-box">
                        <div class="info-label">Tanggal Booking</div>
                        <p class="info-value">{{ $tgl($booking->booking_date) }}</p>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="info-box">
                        <div class="info-label">Status Pembayaran</div>
                        @if($booking->payment_status == 'paid')
                            <span class="badge bg-success fs-6">Lunas</span>
                        @elseif($booking->payment_status == 'pending')
                            <span class="badge bg-warning text-dark fs-6">Belum Bayar</span>
                        @else
                            <span class="badge bg-secondary fs-6">{{ $booking->payment_status }}</span>
                        @endif
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="info-box">
                        <div class="info-label">Tanggal Mulai</div>
                        <p class="info-value">{{ $tgl($booking->start_date) }}</p>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="info-box">
                        <div class="info-label">Tanggal Selesai</div>
                        <p class="info-value">{{ $tgl($booking->end_date) }}</p>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="info-box">
                        <div class="info-label">Durasi</div>
                        <p class="info-value">{{ $booking->duration_months }} bulan</p>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="info-box">
                        <div class="info-label">Total Pembayaran</div>
                        <p class="price-text mb-0">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 flex-wrap">
                @if($booking->payment_status == 'pending')
                    <a href="{{ route('payment.show', $booking) }}" class="btn btn-main">
                        <i class="bi bi-credit-card"></i> Bayar Sekarang
                    </a>
                @endif

                <a href="{{ route('my.bookings') }}" class="btn btn-outline-main">
                    <i class="bi bi-list"></i> Riwayat Pemesanan
                </a>
            </div>
        </div>
    </div>
</div>
@endsection