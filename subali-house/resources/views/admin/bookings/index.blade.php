@extends('layouts.admin')

@section('title', 'Kelola Pemesanan')

@section('content')
@php
    $bookingList = isset($bookings)
        ? collect(method_exists($bookings, 'items') ? $bookings->items() : $bookings)
        : \App\Models\Booking::with(['tenant', 'room'])->latest()->get();

    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $formatTanggal = function ($date) use ($bulan) {
        if (!$date) return '-';
        $date = \Carbon\Carbon::parse($date);
        return $date->format('d') . ' ' . $bulan[(int) $date->format('m')] . ' ' . $date->format('Y');
    };

    $statusPembayaran = function ($status) {
        if (in_array($status, ['paid', 'success', 'settlement'])) {
            return '<span class="badge bg-success">Lunas</span>';
        }
        if ($status === 'pending') {
            return '<span class="badge bg-warning text-dark">Pending</span>';
        }
        if (in_array($status, ['failed', 'failure', 'expired', 'cancelled', 'deny'])) {
            return '<span class="badge bg-danger">Gagal</span>';
        }
        return '-';
    };
@endphp

<style>
    .page-head,
    .table-card {
        background: #fff;
        border: 1px solid #dbe7f3;
        border-radius: 15px;
        box-shadow: 0 8px 22px rgba(13,59,102,.05);
    }

    .page-head {
        padding: 16px;
        margin-bottom: 16px;
    }

    .page-title {
        font-size: 18px;
        font-weight: 850;
        color: #0d3b66;
        margin: 0 0 4px;
    }

    .page-desc {
        font-size: 12px;
        color: #6b7280;
        margin: 0;
    }

    .table-card {
        overflow: hidden;
    }

    .table-card-head {
        padding: 12px 14px;
        border-bottom: 1px solid #dbe7f3;
    }

    .table-card-head h5 {
        font-size: 14px;
        font-weight: 850;
        color: #1f2937;
        margin: 0;
    }

    .action-btn-group .btn {
        padding: 3px 8px;
        font-size: 11px;
        border-radius: 6px;
    }
</style>

<div class="page-head">
    <h2 class="page-title"><i class="bi bi-calendar-check"></i> Kelola Pemesanan</h2>
    <p class="page-desc">Daftar pemesanan kamar Subali House.</p>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="table-card">
    <div class="table-card-head">
        <h5><i class="bi bi-list-check"></i> Daftar Pemesanan</h5>
    </div>

    <div class="table-responsive border-0 rounded-0">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Penghuni</th>
                    <th>Kamar</th>
                    <th>Tanggal Pesan</th>
                    <th>Periode</th>
                    <th>Durasi</th>
                    <th>Total</th>
                    <th>Status Pembayaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($bookingList as $booking)
                    @php
                        $isPaid = in_array($booking->payment_status, ['paid', 'success', 'settlement', 'capture']);
                        $isPending = $booking->payment_status === 'pending';
                        $isActive = $isPaid && $booking->end_date && $booking->end_date >= now();
                    @endphp
                    <tr>
                        <td class="fw-bold">{{ $booking->tenant->name ?? '-' }}</td>
                        <td>{{ $booking->room->room_number ?? '-' }}</td>
                        <td>{{ $formatTanggal($booking->booking_date ?? $booking->created_at) }}</td>
                        <td>
                            {{ $formatTanggal($booking->start_date) }}
                            <br>
                            <small class="text-muted">s/d {{ $formatTanggal($booking->end_date) }}</small>
                        </td>
                        <td>{{ $booking->duration_months ?? 1 }} Bulan</td>
                        <td class="fw-bold">Rp {{ number_format($booking->total_amount ?? 0, 0, ',', '.') }}</td>
                        <td>{!! $statusPembayaran($booking->payment_status ?? null) !!}</td>
                        <td>
                            <div class="action-btn-group d-flex flex-column gap-1">
                                @if($isPending)
                                    <form action="{{ route('admin.bookings.approve', $booking) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-sm w-100" onclick="return confirm('Approve booking ini?')">
                                            <i class="bi bi-check-lg"></i> Approve
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.bookings.reject', $booking) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-danger btn-sm w-100" onclick="return confirm('Reject booking ini?')">
                                            <i class="bi bi-x-lg"></i> Reject
                                        </button>
                                    </form>
                                @endif

                                @if($isPaid && $isActive)
                                    <form action="{{ route('admin.bookings.cancel', $booking) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-danger btn-sm w-100" onclick="return confirm('Cancel booking ini? Kamar akan dikembalikan.')">
                                            <i class="bi bi-x-circle"></i> Cancel
                                        </button>
                                    </form>
                                @endif

                                @if(!$isPaid && !$isPending)
                                    <span class="text-muted" style="font-size:11px;">-</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada data pemesanan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(isset($bookings) && method_exists($bookings, 'links'))
        <div class="p-3">
            {{ $bookings->links() }}
        </div>
    @endif
</div>
@endsection