@extends('layouts.admin')

@section('title', 'Kelola Penghuni')

@section('content')
@php
    $tenantList = isset($tenants)
        ? collect(method_exists($tenants, 'items') ? $tenants->items() : $tenants)
        : \App\Models\Tenant::with('room')->latest()->get();

    $rooms = \App\Models\Room::all()
        ->sortBy(function ($room) {
            preg_match('/\d+/', $room->room_number, $match);
            $number = isset($match[0]) ? (int) $match[0] : 999;
            $statusOrder = $room->status == 'occupied' ? 0 : 1;
            return $statusOrder . '-' . str_pad($number, 4, '0', STR_PAD_LEFT);
        });

    $activeBooking = function ($room) {
        return \App\Models\Booking::where('room_id', $room->id)
            ->whereIn('payment_status', ['paid', 'success', 'settlement', 'capture'])
            ->where(function ($q) {
                $q->whereNull('end_date')
                  ->orWhereDate('end_date', '>=', now());
            })
            ->latest()
            ->first();
    };

    // Get latest booking for tenant (any status)
    $getBookingForTenant = function ($tenant) {
        return \App\Models\Booking::with('room')
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->first();
    };

    // Check if tenant has any successful payment (from payments table)
    $hasPaidPayment = function ($tenant) {
        $bookingIds = \App\Models\Booking::where('tenant_id', $tenant->id)->pluck('id');
        if ($bookingIds->isEmpty()) return false;
        return \App\Models\Payment::whereIn('booking_id', $bookingIds)
            ->where('payment_status', 'success')
            ->exists();
    };

    // Determine if tenant should be considered "paid"
    $isTenantPaid = function ($tenant) use ($getBookingForTenant, $hasPaidPayment) {
        // Check 1: booking payment_status is paid
        $booking = $getBookingForTenant($tenant);
        if ($booking && in_array($booking->payment_status, ['paid', 'success', 'settlement', 'capture'])) {
            return true;
        }
        // Check 2: has a successful payment record in payments table
        if ($hasPaidPayment($tenant)) {
            return true;
        }
        // Check 3: tenant status is active (admin manually approved)
        if ($tenant->status === 'active') {
            return true;
        }
        return false;
    };
@endphp

<style>
    .page-head,.table-card{
        background:#fff;
        border:1px solid #dbe7f3;
        border-radius:15px;
        box-shadow:0 8px 22px rgba(13,59,102,.05);
    }

    .page-head{
        padding:16px;
        margin-bottom:16px;
        display:flex;
        justify-content:space-between;
        align-items:center;
        gap:12px;
        flex-wrap:wrap;
    }

    .page-title{
        font-size:18px;
        font-weight:850;
        color:#0d3b66;
        margin:0 0 4px;
    }

    .page-desc{
        font-size:12px;
        color:#6b7280;
        margin:0;
    }

    .btn-main{
        background:#0d3b66;
        border:1px solid #0d3b66;
        color:#fff;
        border-radius:10px;
        padding:8px 13px;
        font-size:12px;
        font-weight:800;
        text-decoration:none;
    }

    .btn-main:hover{
        background:#092c4c;
        color:#fff;
    }

    .table-card{
        overflow:hidden;
        margin-bottom:16px;
    }

    .table-card .table-responsive{
        overflow-x:auto;
    }

    .table-card .table{
        min-width:900px;
    }

    .table-card-head{
        padding:12px 14px;
        border-bottom:1px solid #dbe7f3;
    }

    .table-card-head h5{
        font-size:14px;
        font-weight:850;
        margin:0;
        color:#1f2937;
    }

    .btn-delete{
        background:#fff;
        border:1px solid #fecaca;
        color:#dc2626;
        border-radius:8px;
        padding:5px 9px;
        font-size:11px;
        font-weight:800;
    }

    .btn-delete:hover{
        background:#fee2e2;
        color:#b91c1c;
    }

    .btn-detail{
        background:#fff;
        border:1px solid #dbe7f3;
        color:#0d3b66;
        border-radius:8px;
        padding:5px 9px;
        font-size:11px;
        font-weight:800;
        text-decoration:none;
    }

    .btn-detail:hover{
        background:#f4f8fc;
        color:#092c4c;
    }

    .btn-rfid{
        background:#0d3b66;
        border:1px solid #0d3b66;
        color:#fff;
        border-radius:8px;
        padding:5px 9px;
        font-size:11px;
        font-weight:800;
    }

    .btn-rfid:hover{
        background:#092c4c;
        color:#fff;
    }

    .badge-active{background:rgba(5,150,105,.12);color:#059669;border:1px solid rgba(5,150,105,.3);font-weight:700}
    .badge-pending{background:rgba(217,119,6,.12);color:#d97706;border:1px solid rgba(217,119,6,.3);font-weight:700}
    .badge-inactive{background:rgba(107,114,128,.12);color:#6b7280;border:1px solid rgba(107,114,128,.3);font-weight:700}

    .stat-card{
        background:#fff;
        border:1px solid #dbe7f3;
        border-radius:12px;
        padding:14px;
        text-align:center;
        box-shadow:0 4px 12px rgba(13,59,102,.04);
    }
    .stat-card .stat-number{font-size:24px;font-weight:900;color:#0d3b66}
    .stat-card .stat-label{font-size:12px;color:#6b7280;font-weight:600}
</style>

<div class="page-head">
    <div>
        <h2 class="page-title"><i class="bi bi-people"></i> Kelola Penghuni</h2>
        <p class="page-desc">Data semua penghuni dan kamar Subali House.</p>
    </div>

    <a href="{{ route('admin.tenants.create') }}" class="btn-main">
        <i class="bi bi-person-plus"></i> Tambah Penghuni
    </a>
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

{{-- Statistics --}}
@php
    $statsTotal = $tenantList->count();
    $statsActive = $tenantList->where('status', 'active')->count();
    $statsPending = $tenantList->where('status', 'pending')->count();
    $statsInactive = $tenantList->whereIn('status', ['inactive', 'blacklisted'])->count();
@endphp
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-number">{{ $statsTotal }}</div>
            <div class="stat-label">Total Penghuni</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-number" style="color:#059669">{{ $statsActive }}</div>
            <div class="stat-label">Aktif (Sudah Bayar)</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-number" style="color:#d97706">{{ $statsPending }}</div>
            <div class="stat-label">Pending (Belum Bayar)</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-number" style="color:#6b7280">{{ $statsInactive }}</div>
            <div class="stat-label">Tidak Aktif</div>
        </div>
    </div>
</div>

<div class="table-card">
    <div class="table-card-head d-flex justify-content-between align-items-center">
        <h5><i class="bi bi-person-lines-fill"></i> Daftar Penghuni</h5>
    </div>

    <div class="table-responsive border-0 rounded-0">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Telepon</th>
                    <th>Kamar</th>
                    <th>RFID</th>
                    <th>Status</th>
                    <th>Pembayaran</th>
                    <th style="min-width:160px;">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($tenantList as $tenant)
                    @php
                        $latestBooking  = $getBookingForTenant($tenant);
                        $tenantIsPaid   = $isTenantPaid($tenant);
                        // Show RFID button for: active tenants OR paid tenants
                        $canAssignRfid  = ($tenant->status === 'active') || $tenantIsPaid;
                        $hasRfid        = !empty($tenant->rfid_code);
                    @endphp
                    <tr>
                        <td class="fw-bold">
                            <a href="{{ route('admin.tenants.show', $tenant) }}" class="text-decoration-none text-dark">
                                {{ $tenant->name }}
                            </a>
                        </td>
                        <td>{{ $tenant->email }}</td>
                        <td>{{ $tenant->phone ?? '-' }}</td>
                        <td>
                            @if($tenant->room)
                                <span class="fw-bold">{{ $tenant->room->room_number }}</span>
                            @elseif($latestBooking && $latestBooking->room)
                                <span class="text-muted">{{ $latestBooking->room->room_number }}</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if($hasRfid)
                                <span class="badge" style="background:rgba(5,150,105,.1);color:#059669;border:1px solid rgba(5,150,105,.25);font-size:11px;">
                                    <i class="bi bi-credit-card-2-front-fill"></i> {{ $tenant->rfid_code }}
                                </span>
                            @elseif($canAssignRfid)
                                <span class="badge" style="background:rgba(217,119,6,.1);color:#d97706;border:1px solid rgba(217,119,6,.25);font-size:11px;">
                                    <i class="bi bi-exclamation-circle"></i> Belum
                                </span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if($tenant->status == 'active')
                                <span class="badge badge-active rounded-pill px-2 py-1">Aktif</span>
                            @elseif($tenant->status == 'pending')
                                <span class="badge badge-pending rounded-pill px-2 py-1">Pending</span>
                            @else
                                <span class="badge badge-inactive rounded-pill px-2 py-1">{{ ucfirst($tenant->status) }}</span>
                            @endif
                        </td>
                        <td>
                            @if($tenantIsPaid)
                                <span class="badge bg-success"><i class="bi bi-check-circle-fill"></i> Lunas</span>
                            @elseif($latestBooking && $latestBooking->payment_status === 'pending')
                                <span class="badge bg-warning text-dark"><i class="bi bi-clock-fill"></i> Belum Bayar</span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                {{-- RFID button: always show for eligible tenants --}}
                                @if($canAssignRfid)
                                    <button type="button"
                                            class="{{ $hasRfid ? 'btn-detail' : 'btn-rfid' }}"
                                            style="{{ $hasRfid ? 'background:#f0fdf4;border-color:#059669;color:#059669;' : '' }}"
                                            data-bs-toggle="modal"
                                            data-bs-target="#rfidModal{{ $tenant->id }}">
                                        <i class="bi bi-credit-card{{ $hasRfid ? '-fill' : '' }}"></i>
                                        {{ $hasRfid ? 'Edit RFID' : 'Assign RFID' }}
                                    </button>
                                @endif
                                <a href="{{ route('admin.tenants.show', $tenant) }}" class="btn-detail">
                                    <i class="bi bi-eye"></i> Detail
                                </a>
                                <form action="{{ route('admin.tenants.destroy', $tenant) }}" method="POST" onsubmit="return confirm('Hapus penghuni ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada penghuni.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(isset($tenants) && method_exists($tenants, 'links'))
        <div class="p-3">
            {{ $tenants->links() }}
        </div>
    @endif
</div>

<div class="table-card">
    <div class="table-card-head">
        <h5><i class="bi bi-door-open"></i> Data Kamar</h5>
    </div>

    <div class="table-responsive border-0 rounded-0">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Nomor Kamar</th>
                    <th>Status</th>
                    <th>Penghuni</th>
                    <th>Durasi</th>
                    <th>Total Harga</th>
                    <th>Hapus</th>
                </tr>
            </thead>

            <tbody>
                @forelse($rooms as $room)
                    @php
                        $isOccupied = $room->status == 'occupied';
                        $booking = $isOccupied ? $activeBooking($room) : null;
                        $durasi = $isOccupied ? ($booking->duration_months ?? 1) : 1;
                        $totalHarga = $isOccupied
                            ? ($booking->total_amount ?? (($room->price ?? 500000) * $durasi))
                            : ($room->price ?? 500000);
                    @endphp

                    <tr>
                        <td class="fw-bold">{{ $room->room_number }}</td>
                        <td>
                            @if($isOccupied)
                                <span class="badge bg-danger">Ditempati</span>
                            @elseif($room->status == 'maintenance')
                                <span class="badge bg-warning text-dark">Perbaikan</span>
                            @else
                                <span class="badge bg-success">Tersedia</span>
                            @endif
                        </td>
                        <td>
                            @if($isOccupied && $booking && $booking->tenant)
                                {{ $booking->tenant->name }}
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>{{ $durasi }} Bulan</td>
                        <td>Rp {{ number_format($totalHarga, 0, ',', '.') }}</td>
                        <td>
                            <form action="{{ route('admin.rooms.destroy', $room) }}" method="POST" onsubmit="return confirm('Kosongkan kamar ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-delete">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Belum ada data kamar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ================================================================
     RFID Assignment Modals — rendered outside table for proper z-index
     Shows for ALL eligible tenants (active OR paid), with or without RFID
     ================================================================ --}}
@foreach($tenantList as $tenant)
    @php
        $latestBooking = $getBookingForTenant($tenant);
        $tenantIsPaid  = $isTenantPaid($tenant);
        $canAssignRfid = ($tenant->status === 'active') || $tenantIsPaid;
        $hasRfid       = !empty($tenant->rfid_code);
        $roomDisplay   = $tenant->room->room_number
                      ?? $latestBooking?->room?->room_number
                      ?? '-';
    @endphp

    @if($canAssignRfid)
        <div class="modal fade" id="rfidModal{{ $tenant->id }}" tabindex="-1" aria-labelledby="rfidModalLabel{{ $tenant->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="border-radius:18px;overflow:hidden;border:0;box-shadow:0 25px 60px rgba(0,0,0,.18);">
                    <form action="{{ route('admin.tenants.register-rfid', $tenant) }}" method="POST">
                        @csrf

                        {{-- Header --}}
                        <div class="modal-header" style="background:linear-gradient(135deg,#0d3b66,#1a5276);color:#fff;padding:20px 24px;">
                            <div>
                                <h5 class="modal-title mb-0 fw-bold" id="rfidModalLabel{{ $tenant->id }}">
                                    <i class="bi bi-credit-card-2-front-fill me-2"></i>
                                    {{ $hasRfid ? 'Edit RFID' : 'Assign RFID' }}
                                </h5>
                                <small style="opacity:.8;">{{ $tenant->name }} · Kamar {{ $roomDisplay }}</small>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>

                        {{-- Body --}}
                        <div class="modal-body p-4">

                            {{-- Current RFID indicator --}}
                            @if($hasRfid)
                                <div class="d-flex align-items-center gap-3 p-3 mb-4 rounded-3" style="background:rgba(5,150,105,.08);border:1px solid rgba(5,150,105,.2);">
                                    <div style="width:44px;height:44px;background:#059669;border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px;flex-shrink:0;">
                                        <i class="bi bi-credit-card-fill"></i>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block">RFID Saat Ini</small>
                                        <strong class="fs-5" style="letter-spacing:2px;color:#059669;">{{ $tenant->rfid_code }}</strong>
                                    </div>
                                </div>
                                <p class="text-muted small mb-3">Masukkan kode RFID baru untuk mengganti kartu yang sudah ada.</p>
                            @else
                                <div class="d-flex align-items-center gap-3 p-3 mb-4 rounded-3" style="background:rgba(217,119,6,.08);border:1px solid rgba(217,119,6,.2);">
                                    <div style="width:44px;height:44px;background:#d97706;border-radius:12px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px;flex-shrink:0;">
                                        <i class="bi bi-exclamation-circle"></i>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block">Status RFID</small>
                                        <strong style="color:#d97706;">Belum Terdaftar</strong>
                                    </div>
                                </div>
                            @endif

                            {{-- RFID input --}}
                            <div class="mb-3">
                                <label class="form-label fw-bold" for="rfid_input_{{ $tenant->id }}">
                                    <i class="bi bi-upc-scan me-1"></i> Kode RFID Baru
                                    <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                       id="rfid_input_{{ $tenant->id }}"
                                       name="rfid_code"
                                       class="form-control form-control-lg"
                                       placeholder="Tap kartu RFID atau ketik kode (misal: A1B2C3D4)"
                                       autocomplete="off"
                                       required
                                       style="border-radius:12px;letter-spacing:2px;font-weight:700;font-size:16px;border:2px solid #dbe7f3;transition:.2s;"
                                       onfocus="this.style.borderColor='#0d3b66'"
                                       onblur="this.style.borderColor='#dbe7f3'">
                                <div class="mt-2 d-flex align-items-center gap-2 text-muted" style="font-size:12px;">
                                    <i class="bi bi-info-circle"></i>
                                    Tempelkan kartu ke RFID reader, kode akan terisi otomatis (jika terhubung),
                                    atau ketik manual dari stiker kartu.
                                </div>
                            </div>

                            {{-- Tenant info summary --}}
                            <div class="p-3 rounded-3" style="background:#f4f8fc;border:1px solid #dbe7f3;">
                                <div class="row g-2">
                                    <div class="col-6">
                                        <small class="text-muted d-block">Penghuni</small>
                                        <strong class="small">{{ $tenant->name }}</strong>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted d-block">Kamar</small>
                                        <strong class="small">{{ $roomDisplay }}</strong>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted d-block">Status</small>
                                        <span class="badge {{ $tenant->status === 'active' ? 'bg-success' : 'bg-warning text-dark' }} small">
                                            {{ ucfirst($tenant->status) }}
                                        </span>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted d-block">Pembayaran</small>
                                        <span class="badge {{ $tenantIsPaid ? 'bg-success' : 'bg-secondary' }} small">
                                            {{ $tenantIsPaid ? 'Lunas' : 'Pending' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Footer --}}
                        <div class="modal-footer" style="padding:16px 24px;border-top:1px solid #eef2f7;">
                            <button type="button" class="btn btn-light fw-bold px-4" data-bs-dismiss="modal" style="border-radius:10px;">
                                Batal
                            </button>
                            <button type="submit" class="btn btn-primary fw-bold px-4" style="border-radius:10px;background:#0d3b66;border-color:#0d3b66;">
                                <i class="bi bi-check-lg me-1"></i>
                                {{ $hasRfid ? 'Update RFID' : 'Simpan RFID' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endforeach

@endsection