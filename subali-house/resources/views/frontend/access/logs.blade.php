@extends('layouts.frontend')

@section('title', 'Log Akses Pintu - Subali House')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-shield-lock"></i> Log Akses Pintu</h2>
        <a href="{{ route('access.logs.export') }}" class="btn btn-success">
            <i class="bi bi-download"></i> Export
        </a>
    </div>

    @if($logs->isEmpty())
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-shield-lock text-muted" style="font-size: 4rem;"></i>
                <h4 class="text-muted mt-3">Belum ada log akses</h4>
                <p class="text-muted">Log akses pintu akan muncul di sini setelah Anda mengakses pintu.</p>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal & Waktu</th>
                                <th>Tipe Akses</th>
                                <th>Metode</th>
                                <th>Status</th>
                                <th>Pintu</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($logs as $log)
                            <tr>
                                <td>
                                    {{ $log->created_at->format('d/m/Y') }}
                                    <br><small class="text-muted">{{ $log->created_at->format('H:i:s') }}</small>
                                </td>
                                <td>
                                    @if($log->access_type == 'entry')
                                        <span class="badge bg-primary"><i class="bi bi-box-arrow-in-right"></i> Masuk</span>
                                    @elseif($log->access_type == 'exit')
                                        <span class="badge bg-info"><i class="bi bi-box-arrow-right"></i> Keluar</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $log->access_type }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($log->access_method == 'rfid')
                                        <span class="badge bg-info"><i class="bi bi-credit-card"></i> RFID</span>
                                    @elseif($log->access_method == 'face')
                                        <span class="badge bg-primary"><i class="bi bi-person-badge"></i> Face</span>
                                    @elseif($log->access_method == 'touch')
                                        <span class="badge bg-secondary"><i class="bi bi-hand-index"></i> Touch</span>
                                    @else
                                        <span class="badge bg-dark">{{ $log->access_method }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($log->access_status == 'success')
                                        <span class="badge bg-success"><i class="bi bi-check"></i> Berhasil</span>
                                    @else
                                        <span class="badge bg-danger"><i class="bi bi-x"></i> Ditolak</span>
                                    @endif
                                </td>
                                <td>
                                    @if($log->door_status == 'unlocked')
                                        <span class="text-success"><i class="bi bi-unlock"></i> Terbuka</span>
                                    @else
                                        <span class="text-secondary"><i class="bi bi-lock"></i> Terkunci</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-center mt-4">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection