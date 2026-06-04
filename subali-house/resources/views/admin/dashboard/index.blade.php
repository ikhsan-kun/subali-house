@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@section('content')
@php
    $totalRooms = \App\Models\Room::count();
    $availableRooms = \App\Models\Room::where('status', 'available')->count();
    $occupiedRooms = \App\Models\Room::where('status', 'occupied')->count();
    $totalTenants = \App\Models\Tenant::count();
    $activeTenants = \App\Models\Tenant::where('status', 'active')->count();
    $totalBookings = \App\Models\Booking::count();
    $paidBookings = \App\Models\Booking::whereIn('payment_status', ['paid', 'success'])->count();
    $totalRevenue = \App\Models\Payment::whereIn('payment_status', ['success', 'paid'])->sum('amount');
    $recentBookings = \App\Models\Booking::with(['tenant', 'room'])->latest()->take(6)->get();
@endphp

<style>
    .dash-head{background:#fff;border:1px solid #dbe7f3;border-radius:15px;padding:16px;margin-bottom:16px;box-shadow:0 8px 22px rgba(13,59,102,.05)}
    .dash-title{font-size:18px;font-weight:850;color:#0d3b66;margin:0 0 4px}
    .dash-desc{font-size:12px;color:#6b7280;margin:0}
    .mini-stat{background:#fff;border:1px solid #dbe7f3;border-radius:14px;padding:14px;height:100%;box-shadow:0 8px 22px rgba(13,59,102,.05)}
    .mini-icon{width:34px;height:34px;border-radius:10px;background:#f4f8fc;color:#0d3b66;display:flex;align-items:center;justify-content:center;margin-bottom:10px}
    .mini-number{font-size:20px;font-weight:850;color:#0d3b66;line-height:1.2}
    .mini-text{font-size:11px;color:#6b7280;font-weight:700;margin-top:5px}
    .dash-card{background:#fff;border:1px solid #dbe7f3;border-radius:15px;overflow:hidden;box-shadow:0 8px 22px rgba(13,59,102,.05)}
    .dash-card-head{padding:12px 14px;border-bottom:1px solid #dbe7f3;display:flex;align-items:center;justify-content:space-between;gap:10px}
    .dash-card-head h5{font-size:14px;font-weight:850;color:#1f2937;margin:0}
</style>

<div class="dash-head">
    <h2 class="dash-title"><i class="bi bi-speedometer2"></i> Dashboard Admin</h2>
    <p class="dash-desc">Ringkasan data utama Subali House.</p>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3">
        <div class="mini-stat">
            <div class="mini-icon"><i class="bi bi-door-open"></i></div>
            <div class="mini-number">{{ $totalRooms }}</div>
            <div class="mini-text">Total Kamar</div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="mini-stat">
            <div class="mini-icon"><i class="bi bi-check-circle"></i></div>
            <div class="mini-number">{{ $availableRooms }}</div>
            <div class="mini-text">Kamar Tersedia</div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="mini-stat">
            <div class="mini-icon"><i class="bi bi-person-fill"></i></div>
            <div class="mini-number">{{ $occupiedRooms }}</div>
            <div class="mini-text">Kamar Ditempati</div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="mini-stat">
            <div class="mini-icon"><i class="bi bi-people"></i></div>
            <div class="mini-number">{{ $activeTenants }}/{{ $totalTenants }}</div>
            <div class="mini-text">Penghuni Aktif</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="mini-stat">
            <div class="mini-icon"><i class="bi bi-calendar-check"></i></div>
            <div class="mini-number">{{ $totalBookings }}</div>
            <div class="mini-text">Total Pemesanan</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="mini-stat">
            <div class="mini-icon"><i class="bi bi-patch-check"></i></div>
            <div class="mini-number">{{ $paidBookings }}</div>
            <div class="mini-text">Pemesanan Lunas</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="mini-stat">
            <div class="mini-icon"><i class="bi bi-cash-coin"></i></div>
            <div class="mini-number">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
            <div class="mini-text">Keuangan Masuk</div>
        </div>
    </div>
</div>

<div class="dash-card">
    <div class="dash-card-head">
        <h5><i class="bi bi-calendar-check"></i> Pemesanan Terbaru</h5>
        <span class="badge bg-secondary">{{ $recentBookings->count() }} Data</span>
    </div>

    <div class="table-responsive border-0 rounded-0">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Penghuni</th>
                    <th>Kamar</th>
                    <th>Durasi</th>
                    <th>Status</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentBookings as $booking)
                    <tr>
                        <td>{{ $booking->tenant->name ?? '-' }}</td>
                        <td>{{ $booking->room->room_number ?? '-' }}</td>
                        <td>{{ $booking->duration_months }} Bulan</td>
                        <td>
                            @if(in_array($booking->payment_status, ['paid', 'success']))
                                <span class="badge bg-success">Lunas</span>
                            @else
                                <span class="badge bg-warning">Belum Bayar</span>
                            @endif
                        </td>
                        <td class="text-end fw-bold">Rp {{ number_format($booking->total_amount ?? 0, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Belum ada pemesanan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection