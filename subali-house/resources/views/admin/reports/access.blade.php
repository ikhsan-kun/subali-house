@extends('layouts.admin')

@section('title', 'Laporan Akses')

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
        return $date->format('d') . ' ' . $bulan[(int) $date->format('m')] . ' ' . $date->format('Y');
    };

    $formatWaktu = function ($date) use ($bulan) {
        if (!$date) return '-';
        $date = \Carbon\Carbon::parse($date);
        return $date->format('d') . ' ' . $bulan[(int) $date->format('m')] . ' ' . $date->format('Y') . ' ' . $date->format('H:i');
    };
@endphp

<style>
    .access-head {
        background: #fff;
        border: 1px solid #dbe7f3;
        border-radius: 15px;
        padding: 16px;
        margin-bottom: 16px;
        box-shadow: 0 8px 22px rgba(13,59,102,.05);
    }

    .access-title {
        font-size: 18px;
        font-weight: 850;
        color: #0d3b66;
        margin: 0 0 4px;
    }

    .access-desc {
        font-size: 12px;
        color: #6b7280;
        margin: 0;
    }

    .filter-card,
    .table-card {
        background: #fff;
        border: 1px solid #dbe7f3;
        border-radius: 15px;
        box-shadow: 0 8px 22px rgba(13,59,102,.05);
    }

    .filter-card {
        padding: 14px;
        margin-bottom: 16px;
    }

    .table-card {
        overflow: hidden;
    }

    .table-card-head {
        padding: 12px 14px;
        border-bottom: 1px solid #dbe7f3;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }

    .table-card-head h5 {
        font-size: 14px;
        color: #1f2937;
        font-weight: 850;
        margin: 0;
    }

    .btn-filter {
        background: #0d3b66;
        border: 1px solid #0d3b66;
        color: #fff;
        border-radius: 10px;
        padding: 8px 14px;
        font-size: 12px;
        font-weight: 750;
    }

    .btn-filter:hover {
        background: #092c4c;
        border-color: #092c4c;
        color: #fff;
    }

    .empty-box {
        padding: 24px;
        text-align: center;
        color: #6b7280;
        font-size: 12px;
    }
</style>

<div class="access-head">
    <h2 class="access-title"><i class="bi bi-clock-history"></i> Laporan Akses</h2>
    <p class="access-desc">Lihat riwayat akses pintu penghuni Subali House.</p>
</div>

<div class="filter-card">
    <form method="GET" action="{{ route('admin.reports.access') }}">
        <div class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="date_from" class="form-control" value="{{ $dateFrom }}">
            </div>

            <div class="col-md-5">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="date_to" class="form-control" value="{{ $dateTo }}">
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-filter w-100">
                    <i class="bi bi-search"></i> Filter
                </button>
            </div>
        </div>
    </form>
</div>

<div class="table-card">
    <div class="table-card-head">
        <h5><i class="bi bi-list-check"></i> Riwayat Akses</h5>
        <span class="badge bg-secondary">{{ $accessLogs->total() }} Data</span>
    </div>

    @if($accessLogs->count())
        <div class="table-responsive border-0 rounded-0">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Tanggal & Waktu</th>
                        <th>Penghuni</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($accessLogs as $log)
                        <tr>
                            <td>{{ $formatWaktu($log->created_at ?? $log->access_time ?? null) }}</td>
                            <td>{{ $log->tenant->name ?? $log->tenant_name ?? '-' }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $log->access_method ?? $log->method ?? '-')) }}</td>
                            <td>
                                @if(($log->status ?? '') == 'success' || ($log->is_success ?? false))
                                    <span class="badge bg-success">Berhasil</span>
                                @elseif(($log->status ?? '') == 'failed')
                                    <span class="badge bg-danger">Gagal</span>
                                @else
                                    <span class="badge bg-secondary">{{ $log->status ?? '-' }}</span>
                                @endif
                            </td>
                            <td>{{ $log->description ?? $log->message ?? $log->notes ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="p-3">
            {{ $accessLogs->links() }}
        </div>
    @else
        <div class="empty-box">Belum ada riwayat akses pada periode ini.</div>
    @endif
</div>
@endsection