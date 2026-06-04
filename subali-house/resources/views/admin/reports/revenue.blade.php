@extends('layouts.admin')

@section('title', 'Laporan Pendapatan')

@section('content')
@php
    $formatRupiah = fn($value) => 'Rp ' . number_format($value ?? 0, 0, ',', '.');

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
@endphp

<style>
    .report-head {
        background: #fff;
        border: 1px solid #dbe7f3;
        border-radius: 15px;
        padding: 16px;
        margin-bottom: 16px;
        box-shadow: 0 8px 22px rgba(13,59,102,.05);
    }

    .report-title {
        font-size: 18px;
        font-weight: 850;
        color: #0d3b66;
        margin: 0 0 4px;
    }

    .report-desc {
        font-size: 12px;
        color: #6b7280;
        margin: 0;
    }

    .filter-card,
    .mini-card,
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

    .mini-card {
        padding: 14px;
        height: 100%;
    }

    .mini-icon {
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

    .mini-value {
        font-size: 20px;
        font-weight: 850;
        color: #0d3b66;
        line-height: 1.2;
    }

    .mini-label {
        font-size: 11px;
        color: #6b7280;
        font-weight: 700;
        margin-top: 4px;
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

<div class="report-head">
    <h2 class="report-title"><i class="bi bi-cash-coin"></i> Laporan Pendapatan</h2>
    <p class="report-desc">Ringkasan pemasukan pembayaran kamar Subali House.</p>
</div>

<div class="filter-card">
    <form method="GET" action="{{ route('admin.reports.revenue') }}">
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

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="mini-card">
            <div class="mini-icon"><i class="bi bi-wallet2"></i></div>
            <div class="mini-value">{{ $formatRupiah($summary['total_revenue'] ?? 0) }}</div>
            <div class="mini-label">Total Pendapatan</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="mini-card">
            <div class="mini-icon"><i class="bi bi-receipt"></i></div>
            <div class="mini-value">{{ $summary['total_transactions'] ?? 0 }}</div>
            <div class="mini-label">Total Transaksi</div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="mini-card">
            <div class="mini-icon"><i class="bi bi-graph-up"></i></div>
            <div class="mini-value">{{ $formatRupiah($summary['average_transaction'] ?? 0) }}</div>
            <div class="mini-label">Rata-rata Transaksi</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="table-card">
            <div class="table-card-head">
                <h5><i class="bi bi-calendar3"></i> Pendapatan Harian</h5>
            </div>

            @if($dailyRevenue->count())
                <div class="table-responsive border-0 rounded-0">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Transaksi</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($dailyRevenue as $item)
                                <tr>
                                    <td>{{ $formatTanggal($item->date) }}</td>
                                    <td>{{ $item->count }}</td>
                                    <td class="text-end fw-bold">{{ $formatRupiah($item->total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-box">Belum ada pendapatan pada periode ini.</div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="table-card">
            <div class="table-card-head">
                <h5><i class="bi bi-credit-card"></i> Metode Pembayaran</h5>
            </div>

            @if($revenueByMethod->count())
                <div class="table-responsive border-0 rounded-0">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Metode</th>
                                <th>Jumlah</th>
                                <th class="text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($revenueByMethod as $item)
                                <tr>
                                    <td>{{ strtoupper($item->payment_method ?? '-') }}</td>
                                    <td>{{ $item->count }}</td>
                                    <td class="text-end fw-bold">{{ $formatRupiah($item->total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-box">Belum ada data metode pembayaran.</div>
            @endif
        </div>
    </div>
</div>

<div class="table-card mt-3">
    <div class="table-card-head">
        <h5><i class="bi bi-calendar-month"></i> Pendapatan Bulanan Tahun Ini</h5>
    </div>

    @if($monthlyRevenue->count())
        <div class="table-responsive border-0 rounded-0">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th>Transaksi</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($monthlyRevenue as $item)
                        <tr>
                            <td>{{ $bulan[(int) $item->month] ?? $item->month }} {{ $item->year }}</td>
                            <td>{{ $item->count }}</td>
                            <td class="text-end fw-bold">{{ $formatRupiah($item->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="empty-box">Belum ada pendapatan bulanan.</div>
    @endif
</div>
@endsection