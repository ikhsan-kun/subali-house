@extends('layouts.admin')

@section('title', 'Log Akses Pintu')

@section('content')
@php
    $logList = isset($accessLogs)
        ? collect(method_exists($accessLogs, 'items') ? $accessLogs->items() : $accessLogs)
        : (isset($logs)
            ? collect(method_exists($logs, 'items') ? $logs->items() : $logs)
            : \App\Models\AccessLog::with('tenant')->latest()->get());

    $logList = $logList->filter(function ($log) {
        return strtolower($log->status ?? '') !== 'pending';
    });

    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $formatWaktu = function ($date) use ($bulan) {
        if (!$date) return '-';
        $date = \Carbon\Carbon::parse($date);
        return $date->format('d') . ' ' . $bulan[(int) $date->format('m')] . ' ' . $date->format('Y') . ' ' . $date->format('H:i');
    };

    $nomorKartu = function ($log) {
        return $log->rfid_code
            ?? $log->rfid_uid
            ?? $log->card_uid
            ?? $log->card_number
            ?? $log->uid
            ?? '-';
    };

    $metodeAkses = function ($log) {
        $method = $log->access_method ?? $log->method ?? '-';

        if (strtolower($method) === 'rfid') {
            return 'Kartu';
        }

        if (strtolower($method) === 'face') {
            return 'Wajah';
        }

        return ucwords(str_replace('_', ' ', $method));
    };

    $statusAkses = function ($status, $success = null) {
        if ($status === 'success' || $success === true || $success === 1) {
            return '<span class="badge bg-success">Berhasil</span>';
        }

        if ($status === 'failed' || $status === 'denied' || $success === false || $success === 0) {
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
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }

    .table-card-head h5 {
        font-size: 14px;
        font-weight: 850;
        color: #1f2937;
        margin: 0;
    }

    .empty-box {
        padding: 24px;
        text-align: center;
        color: #6b7280;
        font-size: 12px;
    }
</style>

<div class="page-head">
    <h2 class="page-title"><i class="bi bi-clock-history"></i> Log Akses Pintu</h2>
    <p class="page-desc">Riwayat akses pintu menggunakan kartu atau wajah.</p>
</div>

<div class="table-card">
    <div class="table-card-head">
        <h5><i class="bi bi-list-check"></i> Riwayat Akses</h5>
        <span class="badge bg-secondary">{{ $logList->count() }} Data</span>
    </div>

    @if($logList->count())
        <div class="table-responsive border-0 rounded-0">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Tanggal & Waktu</th>
                        <th>Penghuni</th>
                        <th>Nomor Kartu</th>
                        <th>Metode</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($logList as $log)
                        <tr>
                            <td>{{ $formatWaktu($log->access_time ?? $log->created_at ?? null) }}</td>
                            <td class="fw-bold">{{ $log->tenant->name ?? $log->tenant_name ?? '-' }}</td>
                            <td>{{ $nomorKartu($log) }}</td>
                            <td>{{ $metodeAkses($log) }}</td>
                            <td>{!! $statusAkses($log->status ?? null, $log->is_success ?? null) !!}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if(isset($accessLogs) && method_exists($accessLogs, 'links'))
            <div class="p-3">
                {{ $accessLogs->links() }}
            </div>
        @elseif(isset($logs) && method_exists($logs, 'links'))
            <div class="p-3">
                {{ $logs->links() }}
            </div>
        @endif
    @else
        <div class="empty-box">Belum ada riwayat akses.</div>
    @endif
</div>
@endsection