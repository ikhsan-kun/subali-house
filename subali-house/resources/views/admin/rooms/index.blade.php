@extends('layouts.admin')

@section('title', 'Kelola Kamar')

@section('content')
@php
    $roomList = isset($rooms)
        ? collect(method_exists($rooms, 'items') ? $rooms->items() : $rooms)
        : \App\Models\Room::all();

    $roomList = $roomList->sortBy(function ($room) {
        preg_match('/\d+/', $room->room_number, $match);
        return isset($match[0]) ? (int) $match[0] : 999;
    });

    $availableRooms = $roomList->where('status', 'available');
    $occupiedRooms = $roomList->where('status', 'occupied');
@endphp

<style>
    .rooms-head{background:#fff;border:1px solid #dbe7f3;border-radius:15px;padding:16px;margin-bottom:16px;box-shadow:0 8px 22px rgba(13,59,102,.05);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
    .rooms-title{font-size:18px;font-weight:850;color:#0d3b66;margin:0 0 4px}
    .rooms-desc{font-size:12px;color:#6b7280;margin:0}
    .btn-main{background:#0d3b66;border:1px solid #0d3b66;color:#fff;border-radius:10px;padding:8px 13px;font-size:12px;font-weight:750;text-decoration:none}
    .btn-main:hover{background:#092c4c;color:#fff}
    .mini-stat,.room-section,.table-card{background:#fff;border:1px solid #dbe7f3;border-radius:15px;box-shadow:0 8px 22px rgba(13,59,102,.05)}
    .mini-stat{padding:14px;height:100%}
    .mini-icon{width:34px;height:34px;border-radius:10px;background:#f4f8fc;color:#0d3b66;display:flex;align-items:center;justify-content:center;margin-bottom:10px}
    .mini-number{font-size:22px;font-weight:850;color:#0d3b66;line-height:1}
    .mini-text{font-size:11px;color:#6b7280;font-weight:700;margin-top:5px}
    .room-section{overflow:hidden;height:100%}
    .room-section-head,.table-card-head{padding:12px 14px;border-bottom:1px solid #dbe7f3;display:flex;align-items:center;justify-content:space-between}
    .room-section-head h5,.table-card-head h5{font-size:14px;font-weight:850;color:#1f2937;margin:0}
    .room-section-body{padding:14px}
    .room-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(125px,1fr));gap:10px}
    .room-pill{border:1px solid #dbe7f3;background:#fff;border-radius:12px;padding:10px 12px;display:flex;align-items:center;justify-content:space-between;gap:8px}
    .room-pill span{font-size:12px;font-weight:800;color:#1f2937}
    .status-dot{width:9px;height:9px;border-radius:50%;display:inline-block}
    .dot-green{background:#16a34a}
    .dot-gray{background:#6b7280}
    .table-card{overflow:hidden;margin-top:16px}
    .btn-action{background:#fff;border:1px solid #dbe7f3;color:#0d3b66;border-radius:8px;padding:5px 9px;font-size:11px;font-weight:750;text-decoration:none}
    .btn-action:hover{background:#f4f8fc;color:#0d3b66}
    .empty-room{border:1px dashed #dbe7f3;background:#f8fbff;border-radius:14px;padding:22px;text-align:center;color:#6b7280;font-size:12px}
</style>

<div class="rooms-head">
    <div>
        <h2 class="rooms-title"><i class="bi bi-door-open"></i> Kelola Kamar</h2>
        <p class="rooms-desc">Data kamar tersedia dan kamar yang sudah ditempati.</p>
    </div>

    @if(Route::has('admin.rooms.create'))
        <a href="{{ route('admin.rooms.create') }}" class="btn-main">
            <i class="bi bi-plus-circle"></i> Tambah Kamar
        </a>
    @endif
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="mini-stat">
            <div class="mini-icon"><i class="bi bi-house-door"></i></div>
            <div class="mini-number">{{ $roomList->count() }}</div>
            <div class="mini-text">Total Kamar</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="mini-stat">
            <div class="mini-icon"><i class="bi bi-check-circle"></i></div>
            <div class="mini-number">{{ $availableRooms->count() }}</div>
            <div class="mini-text">Kamar Tersedia</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="mini-stat">
            <div class="mini-icon"><i class="bi bi-person-fill"></i></div>
            <div class="mini-number">{{ $occupiedRooms->count() }}</div>
            <div class="mini-text">Kamar Ditempati</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="room-section">
            <div class="room-section-head">
                <h5><i class="bi bi-check-circle"></i> Kamar Tersedia</h5>
                <span class="badge bg-success">{{ $availableRooms->count() }}</span>
            </div>

            <div class="room-section-body">
                @if($availableRooms->count())
                    <div class="room-grid">
                        @foreach($availableRooms as $room)
                            <div class="room-pill">
                                <span>{{ $room->room_number }}</span>
                                <i class="status-dot dot-green"></i>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="empty-room">Tidak ada kamar tersedia.</div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="room-section">
            <div class="room-section-head">
                <h5><i class="bi bi-person-fill"></i> Kamar Ditempati</h5>
                <span class="badge bg-secondary">{{ $occupiedRooms->count() }}</span>
            </div>

            <div class="room-section-body">
                @if($occupiedRooms->count())
                    <div class="room-grid">
                        @foreach($occupiedRooms as $room)
                            <div class="room-pill">
                                <span>{{ $room->room_number }}</span>
                                <i class="status-dot dot-gray"></i>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="empty-room">Belum ada kamar yang ditempati.</div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="table-card">
    <div class="table-card-head">
        <h5><i class="bi bi-list-ul"></i> Semua Data Kamar</h5>
    </div>

    <div class="table-responsive border-0 rounded-0">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nomor Kamar</th>
                    <th>Status</th>
                    <th>Harga</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($roomList as $room)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="fw-bold">{{ $room->room_number }}</td>
                        <td>
                            @if($room->status == 'available')
                                <span class="badge bg-success">Tersedia</span>
                            @elseif($room->status == 'occupied')
                                <span class="badge bg-secondary">Ditempati</span>
                            @else
                                <span class="badge bg-warning">{{ ucfirst($room->status) }}</span>
                            @endif
                        </td>
                        <td>Rp {{ number_format($room->price ?? 500000, 0, ',', '.') }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.rooms.edit', $room) }}" class="btn-action">
                                <i class="bi bi-pencil"></i> Edit
                            </a>

                            <form action="{{ route('admin.rooms.destroy', $room) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kamar ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn-action">
                                    <i class="bi bi-trash"></i> Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Belum ada data kamar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection