@extends('layouts.admin')

@section('title', 'Kelola Face Recognition - Admin Subali House')

@section('content')
<style>
    .face-stat-card{background:#fff;border:1px solid #dbe7f3;border-radius:16px;padding:18px;text-align:center;box-shadow:0 4px 16px rgba(13,59,102,.06)}
    .face-stat-num{font-size:28px;font-weight:900;color:#0d3b66}
    .face-stat-label{font-size:12px;color:#6b7280;font-weight:600}
    .face-table-card{background:#fff;border:1px solid #dbe7f3;border-radius:16px;overflow:hidden;box-shadow:0 4px 16px rgba(13,59,102,.06)}
    .face-table-head{padding:14px 18px;border-bottom:1px solid #dbe7f3;display:flex;justify-content:space-between;align-items:center}
    .face-table-head h5{margin:0;font-size:14px;font-weight:850;color:#1f2937}
    .avatar-circle{width:44px;height:44px;border-radius:50%;object-fit:cover;border:2px solid #dbe7f3}
    .avatar-placeholder{width:44px;height:44px;border-radius:50%;background:#f4f8fc;border:2px solid #dbe7f3;display:flex;align-items:center;justify-content:center;color:#6b7280;font-size:18px}
    .btn-manage{background:#0d3b66;color:#fff;border:0;border-radius:8px;padding:5px 12px;font-size:12px;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:4px;transition:.2s}
    .btn-manage:hover{background:#092c4c;color:#fff}
    .badge-face-ok{background:rgba(5,150,105,.1);color:#059669;border:1px solid rgba(5,150,105,.25);border-radius:999px;padding:3px 10px;font-size:11px;font-weight:700}
    .badge-face-no{background:rgba(107,114,128,.1);color:#6b7280;border:1px solid rgba(107,114,128,.2);border-radius:999px;padding:3px 10px;font-size:11px;font-weight:700}
    .badge-rfid-ok{background:rgba(13,59,102,.1);color:#0d3b66;border:1px solid rgba(13,59,102,.2);border-radius:999px;padding:3px 10px;font-size:11px;font-weight:700}
</style>

<div class="page-head" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
    <div>
        <h2 class="page-title"><i class="bi bi-person-bounding-box"></i> Kelola Face Recognition</h2>
        <p class="page-desc" style="margin:0;color:#6b7280;font-size:13px;">Daftarkan dan kelola data wajah penghuni untuk akses pintu.</p>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

{{-- Stats --}}
@php
    $allTenants   = \App\Models\Tenant::with('room')->get();
    $faceCount    = $allTenants->whereNotNull('face_encoding')->count();
    $noFaceCount  = $allTenants->whereNull('face_encoding')->count();
    $rfidCount    = $allTenants->whereNotNull('rfid_code')->count();
    $bothCount    = $allTenants->whereNotNull('face_encoding')->whereNotNull('rfid_code')->count();
@endphp
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="face-stat-card">
            <div class="face-stat-num">{{ $allTenants->count() }}</div>
            <div class="face-stat-label">Total Penghuni</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="face-stat-card" style="border-color:rgba(5,150,105,.3)">
            <div class="face-stat-num" style="color:#059669">{{ $faceCount }}</div>
            <div class="face-stat-label">Wajah Terdaftar</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="face-stat-card" style="border-color:rgba(217,119,6,.3)">
            <div class="face-stat-num" style="color:#d97706">{{ $noFaceCount }}</div>
            <div class="face-stat-label">Belum Daftar Wajah</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="face-stat-card" style="border-color:rgba(13,59,102,.3)">
            <div class="face-stat-num" style="color:#0d3b66">{{ $rfidCount }}</div>
            <div class="face-stat-label">Punya RFID</div>
        </div>
    </div>
</div>

<div class="face-table-card">
    <div class="face-table-head">
        <h5><i class="bi bi-people-fill me-1"></i> Daftar Penghuni & Status Face</h5>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="search" class="form-control form-control-sm"
                   placeholder="Cari nama / email..." value="{{ request('search') }}"
                   style="border-radius:8px;width:220px;font-size:12px;">
            <button type="submit" class="btn btn-sm btn-primary px-3" style="border-radius:8px;font-size:12px;">
                <i class="bi bi-search"></i>
            </button>
            @if(request('search'))
                <a href="{{ route('admin.faces.index') }}" class="btn btn-sm btn-light px-3" style="border-radius:8px;font-size:12px;">
                    <i class="bi bi-x"></i>
                </a>
            @endif
        </form>
    </div>

    <div class="table-responsive" style="min-width:700px;">
        <table class="table table-hover mb-0" style="font-size:12px;">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Nama Penghuni</th>
                    <th>Kamar</th>
                    <th>Status Penghuni</th>
                    <th>Wajah</th>
                    <th>RFID</th>
                    <th style="min-width:110px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tenants as $tenant)
                    <tr>
                        <td>
                            @if($tenant->photo)
                                <img src="{{ asset('storage/' . $tenant->photo) }}" class="avatar-circle" alt="{{ $tenant->name }}">
                            @else
                                <div class="avatar-placeholder">
                                    <i class="bi bi-person"></i>
                                </div>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $tenant->name }}</strong>
                            <br><small class="text-muted">{{ $tenant->email }}</small>
                        </td>
                        <td>
                            @if($tenant->room)
                                <span style="background:rgba(13,59,102,.1);color:#0d3b66;border-radius:6px;padding:3px 8px;font-size:11px;font-weight:700;">
                                    {{ $tenant->room->room_number }}
                                </span>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if($tenant->status === 'active')
                                <span class="badge-face-ok"><i class="bi bi-check-circle-fill"></i> Aktif</span>
                            @elseif($tenant->status === 'pending')
                                <span style="background:rgba(217,119,6,.1);color:#d97706;border:1px solid rgba(217,119,6,.2);border-radius:999px;padding:3px 10px;font-size:11px;font-weight:700;">
                                    <i class="bi bi-clock"></i> Pending
                                </span>
                            @else
                                <span class="badge-face-no">{{ ucfirst($tenant->status) }}</span>
                            @endif
                        </td>
                        <td>
                            @if($tenant->face_encoding)
                                <span class="badge-face-ok">
                                    <i class="bi bi-person-bounding-box"></i> Terdaftar
                                </span>
                            @else
                                <span class="badge-face-no">
                                    <i class="bi bi-x-circle"></i> Belum
                                </span>
                            @endif
                        </td>
                        <td>
                            @if($tenant->rfid_code)
                                <span class="badge-rfid-ok">
                                    <i class="bi bi-credit-card-fill"></i> {{ $tenant->rfid_code }}
                                </span>
                            @else
                                <span class="badge-face-no">Belum</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('admin.faces.manage', $tenant) }}" class="btn-manage">
                                <i class="bi bi-camera-fill"></i>
                                {{ $tenant->face_encoding ? 'Update' : 'Daftarkan' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="bi bi-people" style="font-size:2rem;display:block;margin-bottom:8px;opacity:.3;"></i>
                            Belum ada penghuni.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($tenants->hasPages())
        <div class="p-3">
            {{ $tenants->withQueryString()->links() }}
        </div>
    @endif
</div>
@endsection