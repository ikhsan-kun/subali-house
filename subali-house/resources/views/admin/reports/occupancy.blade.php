@extends('layouts.admin')

@section('title', 'Laporan Kamar')

@section('content')
@php
    $rooms = \App\Models\Room::all()->sortBy(function ($room) {
        preg_match('/\d+/', $room->room_number, $match);
        return isset($match[0]) ? (int) $match[0] : 999;
    });

    $occupiedRooms = $rooms->where('status', 'occupied');

    $availableRooms = $rooms->filter(function ($room) {
        return $room->status !== 'occupied';
    });
@endphp

<style>
    .room-report-head,
    .mini-stat,
    .room-list-card {
        background: #fff;
        border: 1px solid #dbe7f3;
        border-radius: 15px;
        box-shadow: 0 8px 22px rgba(13,59,102,.05);
    }

    .room-report-head {
        padding: 16px;
        margin-bottom: 16px;
    }

    .room-report-title {
        font-size: 18px;
        font-weight: 850;
        color: #0d3b66;
        margin: 0 0 4px;
    }

    .room-report-desc {
        font-size: 12px;
        color: #6b7280;
        margin: 0;
    }

    .mini-stat {
        padding: 14px;
        height: 100%;
    }

    .mini-stat-icon {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: #f4f8fc;
        color: #0d3b66;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 10px;
    }

    .mini-stat-number {
        font-size: 22px;
        font-weight: 850;
        color: #0d3b66;
        line-height: 1;
    }

    .mini-stat-text {
        font-size: 11px;
        color: #6b7280;
        font-weight: 700;
        margin-top: 5px;
    }

    .room-list-card {
        overflow: hidden;
        height: 100%;
    }

    .room-list-head {
        padding: 12px 14px;
        border-bottom: 1px solid #dbe7f3;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .room-list-head h5 {
        margin: 0;
        font-size: 14px;
        font-weight: 850;
        color: #1f2937;
    }

    .room-list-body {
        padding: 14px;
    }

    .room-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
        gap: 10px;
    }

    .room-pill {
        border: 1px solid #dbe7f3;
        background: #fff;
        border-radius: 12px;
        padding: 10px 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .room-pill span {
        font-size: 12px;
        font-weight: 800;
        color: #1f2937;
    }

    .status-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        display: inline-block;
    }

    .dot-green {
        background: #16a34a;
    }

    .dot-red {
        background: #dc2626;
    }

    .empty-room {
        border: 1px dashed #dbe7f3;
        background: #f8fbff;
        border-radius: 14px;
        padding: 22px;
        text-align: center;
        color: #6b7280;
        font-size: 12px;
    }
</style>

<div class="room-report-head">
    <h2 class="room-report-title"><i class="bi bi-door-open"></i> Laporan Kamar</h2>
    <p class="room-report-desc">Lihat nomor kamar yang masih tersedia dan yang sudah ditempati.</p>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="mini-stat">
            <div class="mini-stat-icon"><i class="bi bi-house-door"></i></div>
            <div class="mini-stat-number">{{ $rooms->count() }}</div>
            <div class="mini-stat-text">Total Kamar</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="mini-stat">
            <div class="mini-stat-icon"><i class="bi bi-check-circle"></i></div>
            <div class="mini-stat-number">{{ $availableRooms->count() }}</div>
            <div class="mini-stat-text">Kamar Tersedia</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="mini-stat">
            <div class="mini-stat-icon"><i class="bi bi-person-fill"></i></div>
            <div class="mini-stat-number">{{ $occupiedRooms->count() }}</div>
            <div class="mini-stat-text">Kamar Ditempati</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="room-list-card">
            <div class="room-list-head">
                <h5><i class="bi bi-person-fill"></i> Kamar Ditempati</h5>
                <span class="badge bg-danger">{{ $occupiedRooms->count() }}</span>
            </div>

            <div class="room-list-body">
                @if($occupiedRooms->count())
                    <div class="room-grid">
                        @foreach($occupiedRooms as $room)
                            <div class="room-pill">
                                <span>{{ $room->room_number }}</span>
                                <i class="status-dot dot-red"></i>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="empty-room">Belum ada kamar yang ditempati.</div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="room-list-card">
            <div class="room-list-head">
                <h5><i class="bi bi-check-circle"></i> Kamar Tersedia</h5>
                <span class="badge bg-success">{{ $availableRooms->count() }}</span>
            </div>

            <div class="room-list-body">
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
</div>
@endsection