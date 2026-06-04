@extends('layouts.admin')

@section('title', 'Laporan')

@section('content')
<style>
    .report-wrap {
        max-width: 1100px;
    }

    .report-head {
        background: #fff;
        border: 1px solid #dbe7f3;
        border-radius: 16px;
        padding: 18px;
        margin-bottom: 18px;
        box-shadow: 0 8px 22px rgba(13, 59, 102, .05);
    }

    .report-title {
        color: #0d3b66;
        font-size: 20px;
        font-weight: 850;
        margin-bottom: 5px;
    }

    .report-desc {
        color: #6b7280;
        font-size: 13px;
        margin-bottom: 0;
    }

    .report-card {
        background: #fff;
        border: 1px solid #dbe7f3;
        border-radius: 16px;
        padding: 18px;
        height: 100%;
        transition: .2s;
        box-shadow: 0 8px 22px rgba(13, 59, 102, .05);
    }

    .report-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 14px 30px rgba(13, 59, 102, .09);
    }

    .report-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: #f4f8fc;
        color: #0d3b66;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
        margin-bottom: 12px;
    }

    .report-card h5 {
        color: #1f2937;
        font-size: 15px;
        font-weight: 850;
        margin-bottom: 7px;
    }

    .report-card p {
        color: #6b7280;
        font-size: 12px;
        line-height: 1.7;
        margin-bottom: 16px;
    }

    .btn-report {
        background: #0d3b66;
        border: 1px solid #0d3b66;
        color: #fff;
        border-radius: 10px;
        padding: 8px 13px;
        font-size: 12px;
        font-weight: 750;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-report:hover {
        background: #092c4c;
        border-color: #092c4c;
        color: #fff;
    }
</style>

<div class="report-wrap">
    <div class="report-head">
        <h2 class="report-title"><i class="bi bi-file-earmark-bar-graph"></i> Laporan</h2>
        <p class="report-desc">Kelola dan lihat laporan Subali House secara ringkas.</p>
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="report-card">
                <div class="report-icon">
                    <i class="bi bi-cash-coin"></i>
                </div>
                <h5>Laporan Pendapatan</h5>
                <p>Lihat laporan pemasukan dari pembayaran kamar yang sudah masuk.</p>
                <a href="{{ route('admin.reports.revenue') }}" class="btn-report">
                    Lihat Laporan <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>

        <div class="col-md-4">
            <div class="report-card">
                <div class="report-icon">
                    <i class="bi bi-door-open"></i>
                </div>
                <h5>Laporan Kamar</h5>
                <p>Lihat status kamar, kamar tersedia, dan kamar yang sedang ditempati.</p>
                <a href="{{ route('admin.reports.occupancy') }}" class="btn-report">
                    Lihat Laporan <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>

        <div class="col-md-4">
            <div class="report-card">
                <div class="report-icon">
                    <i class="bi bi-clock-history"></i>
                </div>
                <h5>Laporan Akses</h5>
                <p>Lihat riwayat akses pintu penghuni menggunakan kartu atau wajah.</p>
                <a href="{{ route('admin.reports.access') }}" class="btn-report">
                    Lihat Laporan <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection