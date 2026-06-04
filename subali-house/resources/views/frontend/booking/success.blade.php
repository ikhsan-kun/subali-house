@extends('layouts.frontend')

@section('title', 'Pembayaran Berhasil - Subali House')

@section('content')
@php
    $booking = \App\Models\Booking::with(['room', 'tenant'])->find($booking->id) ?? $booking;
    $successData = session('last_success_booking_data', []);

    $tenant = \App\Models\Tenant::where('email', auth()->user()->email)->first() ?? $booking->tenant;
    $room = $booking->room;

    if (!$room && !empty($booking->room_id)) {
        $room = \App\Models\Room::find($booking->room_id);
    }

    if (!$tenant && !empty($booking->tenant_id)) {
        $tenant = \App\Models\Tenant::find($booking->tenant_id);
    }

    $nomorKartu = $room->room_number ?? ($successData['room_number'] ?? '');

    preg_match('/\d+/', $nomorKartu, $roomMatch);
    $nomorKamar = $roomMatch[0] ?? null;

    if (!$nomorKamar && !empty($successData['room_id'])) {
        $roomData = \App\Models\Room::find($successData['room_id']);
        preg_match('/\d+/', $roomData->room_number ?? '', $roomDataMatch);
        $nomorKamar = $roomDataMatch[0] ?? null;
    }

    if (!$nomorKamar && !empty($booking->room_id)) {
        $roomData = \App\Models\Room::find($booking->room_id);
        preg_match('/\d+/', $roomData->room_number ?? '', $dbRoomMatch);
        $nomorKamar = $dbRoomMatch[0] ?? null;
    }

    $nomorKamar = $nomorKamar ?? '1';
    $namaKamar = 'Kamar ' . $nomorKamar;

    // Gunakan rfid_code sebagai identifier utama kartu akses
    $rfidCode = $tenant->rfid_code ?? $tenant->rfid_uid ?? null;
    $nomorKartuText = $rfidCode ? $rfidCode : ('Nomor Kartu ' . ($tenant->access_card_number ?? $nomorKamar));

    $startDate = $booking->start_date ?? ($successData['start_date'] ?? now()->toDateString());
    $endDate = $booking->end_date ?? ($successData['end_date'] ?? now()->addMonth()->toDateString());
    $durationMonths = $booking->duration_months ?? ($successData['duration_months'] ?? 1);
    $totalAmount = $booking->total_amount ?? ($successData['total_amount'] ?? 0);

    $wajahTerdaftar = !empty($tenant->face_encoding)
        || !empty($tenant->face_id)
        || !empty($tenant->face_image);

    $bulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    $formatTanggal = function ($date) use ($bulan) {
        if (!$date) {
            return '';
        }

        $date = \Carbon\Carbon::parse($date);

        return $date->format('d') . ' ' . $bulan[(int) $date->format('m')] . ' ' . $date->format('Y');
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

    .success-page {
        background: #f8fbff;
        min-height: 75vh;
        padding: 55px 0;
    }

    .success-card {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 26px;
        box-shadow: 0 22px 60px rgba(13, 59, 102, .12);
        overflow: hidden;
    }

    .success-head {
        background: linear-gradient(135deg, var(--nav), var(--accent));
        color: #fff;
        padding: 34px 28px;
        text-align: center;
    }

    .success-icon {
        width: 72px;
        height: 72px;
        border-radius: 50%;
        background: rgba(255, 255, 255, .16);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 38px;
        margin-bottom: 14px;
    }

    .success-title {
        font-size: 28px;
        font-weight: 900;
        margin-bottom: 6px;
    }

    .success-desc {
        font-size: 14px;
        opacity: .9;
        margin: 0;
    }

    .success-body {
        padding: 28px;
    }

    .info-box {
        border: 1px solid var(--line);
        background: #fff;
        border-radius: 20px;
        padding: 20px;
        height: 100%;
    }

    .info-icon {
        width: 46px;
        height: 46px;
        border-radius: 16px;
        background: var(--soft);
        color: var(--nav);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 23px;
        margin-bottom: 12px;
    }

    .info-title {
        color: var(--dark);
        font-size: 16px;
        font-weight: 900;
        margin-bottom: 8px;
    }

    .info-text {
        color: var(--muted);
        font-size: 13px;
        line-height: 1.7;
        margin-bottom: 12px;
    }

    .card-number {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: var(--nav);
        color: #fff;
        border-radius: 999px;
        padding: 9px 15px;
        font-size: 14px;
        font-weight: 900;
        margin-bottom: 8px;
    }

    .booking-summary {
        background: rgba(34, 197, 94, .10);
        border: 1px solid rgba(34, 197, 94, .25);
        border-radius: 20px;
        padding: 20px;
        margin-top: 22px;
    }

    .summary-title {
        color: #15803d;
        font-weight: 900;
        margin-bottom: 14px;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        gap: 14px;
        padding: 8px 0;
        border-bottom: 1px dashed rgba(34, 197, 94, .22);
        font-size: 14px;
    }

    .summary-row span:first-child {
        color: var(--muted);
    }

    .summary-row span:last-child {
        font-weight: 800;
        color: var(--dark);
        text-align: right;
    }

    .btn-main,
    .btn-outline-main {
        border-radius: 999px;
        font-weight: 850;
        padding: 11px 18px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }

    .btn-main {
        background: var(--nav);
        border: 1px solid var(--nav);
        color: #fff;
    }

    .btn-main:hover {
        background: #092c4c;
        color: #fff;
    }

    .btn-outline-main {
        background: #fff;
        border: 1px solid var(--nav);
        color: var(--nav);
    }

    .btn-outline-main:hover {
        background: var(--nav);
        color: #fff;
    }
</style>

<div class="success-page">
    <div class="container">
        <div class="success-card">
            <div class="success-head">
                <div class="success-icon">
                    <i class="bi bi-check-circle"></i>
                </div>

                <h1 class="success-title">Pembayaran Berhasil</h1>
                <p class="success-desc">Pemesanan {{ $namaKamar }} sudah berhasil diproses.</p>
            </div>

            <div class="success-body">
                @if(session('success'))
                    <div class="alert alert-success d-flex align-items-center gap-2 mb-4" role="alert">
                        <i class="bi bi-check-circle-fill fs-5"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif
                @if(session('info'))
                    <div class="alert alert-info d-flex align-items-center gap-2 mb-4" role="alert">
                        <i class="bi bi-info-circle-fill fs-5"></i>
                        <span>{{ session('info') }}</span>
                    </div>
                @endif
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="info-box">
                            <div class="info-icon">
                                <i class="bi bi-credit-card"></i>
                            </div>

                            <div class="info-title">Kartu Akses RFID</div>

                            @if($rfidCode)
                                <p class="info-text">
                                    Kartu RFID Anda sudah terdaftar dan siap digunakan untuk akses masuk kamar.
                                </p>
                                <div class="card-number mb-2">
                                    <i class="bi bi-credit-card-fill"></i>
                                    {{ $rfidCode }}
                                </div>
                                <span class="badge bg-success" style="font-size:12px;"><i class="bi bi-check-circle-fill"></i> RFID Aktif</span>
                            @else
                                <p class="info-text">
                                    RFID belum ditetapkan. Admin akan segera mengassign kartu RFID untuk akses pintu Anda.
                                </p>
                                <span class="badge bg-warning text-dark" style="font-size:12px;"><i class="bi bi-clock"></i> Menunggu Admin</span>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="info-box">
                            <div class="info-icon">
                                <i class="bi bi-person-bounding-box"></i>
                            </div>

                            <div class="info-title">Daftarkan Wajah Anda</div>

                            @if($wajahTerdaftar)
                                <p class="info-text">
                                    Wajah Anda sudah terdaftar untuk akses masuk.
                                </p>

                                <span class="badge bg-success">Akses Wajah Aktif</span>
                            @else
                                <p class="info-text">
                                    Daftarkan wajah agar bisa akses masuk menggunakan scan wajah.
                                </p>

                                <div class="d-flex gap-2 flex-wrap">
                                    <a href="{{ route('face.register') }}" class="btn-main">
                                        <i class="bi bi-person-bounding-box"></i> Daftarkan Wajah
                                    </a>

                                    <a href="{{ route('user.dashboard') }}" class="btn-outline-main">
                                        Nanti
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="booking-summary">
                    <h5 class="summary-title">
                        <i class="bi bi-receipt"></i> Ringkasan Pembayaran
                    </h5>

                    <div class="summary-row">
                        <span>Kamar</span>
                        <span>{{ $namaKamar }}</span>
                    </div>

                    <div class="summary-row">
                        <span>Mulai Tanggal</span>
                        <span>{{ $formatTanggal($startDate) }}</span>
                    </div>

                    <div class="summary-row">
                        <span>Sampai Tanggal</span>
                        <span>{{ $formatTanggal($endDate) }}</span>
                    </div>

                    <div class="summary-row">
                        <span>Durasi</span>
                        <span>{{ $durationMonths }} bulan</span>
                    </div>

                    <div class="summary-row">
                        <span>Total Bayar</span>
                        <span>Rp {{ number_format($totalAmount, 0, ',', '.') }}</span>
                    </div>

                    <div class="summary-row" style="border-bottom:0">
                        <span>Status</span>
                        <span>Pembayaran Berhasil</span>
                    </div>
                </div>

                <div class="text-center mt-4">
                    <a href="{{ route('user.dashboard') }}" class="btn-main">
                        <i class="bi bi-speedometer2"></i> Ke Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection